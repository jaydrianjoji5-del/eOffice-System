<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Document;
use App\Models\DocumentAccessRequest;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DashboardReportsTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_dashboard_is_strictly_personal_and_only_shows_accessible_task_documents(): void
    {
        $staff = User::factory()->staff()->create();
        $other = User::factory()->staff()->create();
        $draft = Document::factory()->create(['Title' => 'My draft', 'Status' => 'Draft', 'Uploaded_By' => $staff->getKey()]);
        Document::factory()->create(['Title' => 'My pending', 'Status' => 'Pending', 'Uploaded_By' => $staff->getKey()]);
        Document::factory()->create(['Title' => 'My rejected', 'Status' => 'Rejected', 'Uploaded_By' => $staff->getKey()]);
        Document::factory()->create(['Status' => 'Approved', 'Uploaded_By' => $staff->getKey()]);
        Document::factory()->create(['Status' => 'Authorized', 'Uploaded_By' => $staff->getKey()]);
        $shared = Document::factory()->create(['Title' => 'Shared document', 'Status' => 'Draft', 'Uploaded_By' => $other->getKey()]);
        $private = Document::factory()->create(['Title' => 'Private other document', 'Status' => 'Draft', 'Uploaded_By' => $other->getKey()]);
        $shared->users()->attach($staff, ['access_role' => 'Viewer']);
        $draft->users()->attach($staff, ['access_role' => 'Author']);
        $activeTask = Task::factory()->create(['Task_Description' => 'My assigned task', 'Status' => 'Assigned', 'User_ID' => $staff->getKey()]);
        $activeTask->documents()->attach([$shared->getKey(), $private->getKey()]);
        Task::factory()->create(['Status' => 'In Progress', 'User_ID' => $staff->getKey()]);
        Task::factory()->create(['Status' => 'Completed', 'User_ID' => $staff->getKey()]);
        Task::factory()->create(['Task_Description' => 'Other staff task', 'Status' => 'Assigned', 'User_ID' => $other->getKey()]);

        $this->actingAs($staff)->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('draftPendingCount', 2)
            ->assertViewHas('approvedAuthorizedCount', 2)
            ->assertViewHas('activeTaskCount', 2)
            ->assertViewHas('sharedDocumentCount', 1)
            ->assertViewHas('taskCounts', fn ($counts) => $counts->all() === ['Assigned' => 1, 'Completed' => 1, 'In Progress' => 1])
            ->assertSee('My draft')
            ->assertSee('My rejected')
            ->assertSee(route('documents.draft', $draft))
            ->assertSee('My assigned task')
            ->assertSee('Shared document')
            ->assertDontSee('Other staff task')
            ->assertDontSee('Private other document')
            ->assertDontSee('Document Lifecycle')
            ->assertSee('personalTaskChart');
    }

    public function test_admin_dashboard_shows_system_counts_and_action_queues(): void
    {
        $admin = User::factory()->admin()->create();
        $staff = User::factory()->staff()->create();
        $pending = Document::factory()->create(['Title' => 'Pending review item', 'Status' => 'Pending', 'Uploaded_By' => $staff->getKey()]);
        $request = DocumentAccessRequest::query()->create([
            'Document_ID' => $pending->getKey(),
            'Requester_ID' => $admin->getKey(),
            'Status' => 'Pending',
        ]);
        Task::factory()->create(['Status' => 'Assigned', 'User_ID' => $staff->getKey()]);
        Task::factory()->create(['Status' => 'In Progress', 'User_ID' => $staff->getKey()]);
        Task::factory()->create(['Status' => 'Completed', 'User_ID' => $staff->getKey()]);
        foreach (range(1, 6) as $index) {
            $log = ActivityLog::record($staff, "Action {$index}", 'Activity detail');
            $log->forceFill(['created_at' => now()->subMinutes(6 - $index)])->save();
        }

        $this->actingAs($admin)->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('totalDocumentCount', 1)
            ->assertViewHas('pendingDocumentCount', 1)
            ->assertViewHas('activeTaskCount', 2)
            ->assertViewHas('activeUserCount', 2)
            ->assertSee('Pending review item')
            ->assertSee(route('documents.show', $pending))
            ->assertSee(route('document-access-requests.handle', $request))
            ->assertSee('Action 6')
            ->assertDontSee('Action 1')
            ->assertDontSee('documentStatusChart');
    }

    public function test_admin_dashboard_falls_back_when_access_request_table_is_missing(): void
    {
        $admin = User::factory()->admin()->create();
        Document::factory()->create(['Title' => 'Fallback pending document', 'Status' => 'Pending']);
        Schema::drop('document_access_requests');

        $this->actingAs($admin)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Fallback pending document')
            ->assertSee('Access requests are unavailable');
    }

    public function test_reports_are_admin_only_and_include_complete_ledgers_and_filtered_counts(): void
    {
        $admin = User::factory()->admin()->create();
        $staff = User::factory()->staff()->create();
        $this->actingAs($staff)->get(route('reports.index'))->assertForbidden();
        $this->get(route('admin.reports.index'))->assertForbidden();

        $documents = Document::factory()->count(26)->create([
            'Status' => 'Pending',
            'Types' => 'External Letter',
            'Uploaded_By' => $staff->getKey(),
            'created_at' => '2026-01-15 12:00:00',
        ]);
        $document = $documents->last();
        $document->update(['Title' => 'Last audit document']);
        $task = Task::factory()->create([
            'Task_Description' => 'Matching audit task',
            'Status' => 'Assigned',
            'User_ID' => $staff->getKey(),
            'created_at' => '2026-01-16 12:00:00',
        ]);
        $task->documents()->attach($document);
        $outsideTask = Task::factory()->create([
            'Task_Description' => 'Outside date task',
            'Status' => 'Completed',
            'User_ID' => $staff->getKey(),
            'created_at' => '2026-02-01 12:00:00',
        ]);
        $outsideTask->documents()->attach($document);

        $this->actingAs($admin)->get(route('reports.index'))
            ->assertOk()
            ->assertViewHas('documents', fn ($items) => $items->count() === 26)
            ->assertViewHas('tasks', fn ($items) => $items->count() === 2)
            ->assertSee('Last audit document')
            ->assertSee('Outside date task')
            ->assertSee('Official ICT Department Summary Report')
            ->assertSee('Statistical Summary Table')
            ->assertSee('documentStatusChart')
            ->assertSee('taskStatusChart')
            ->assertSee('systemOverviewChart');

        $this->get(route('admin.reports.index', [
            'from' => '2026-01-01', 'to' => '2026-01-31', 'Types' => 'External Letter',
            'Status' => 'Pending', 'Task_Status' => 'Assigned',
        ]))
            ->assertOk()
            ->assertViewHas('documents', fn ($items) => $items->count() === 1 && $items->first()->is($document))
            ->assertViewHas('tasks', fn ($items) => $items->count() === 1 && $items->first()->is($task))
            ->assertViewHas('documentCounts', fn ($counts) => $counts->get('Pending') === 1)
            ->assertViewHas('taskCounts', fn ($counts) => $counts->get('Assigned') === 1)
            ->assertSee('Last audit document')
            ->assertSee('Matching audit task')
            ->assertDontSee('Outside date task');

        $this->get(route('reports.index', ['from' => '2026-02-01', 'to' => '2026-01-01']))
            ->assertSessionHasErrors('to');
    }
}
