<?php

namespace Tests\Feature;

use App\Models\Document;
use App\Models\DocumentAccessRequest;
use App\Models\DocumentComment;
use App\Models\Task;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BaselineWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_seeder_removes_legacy_sample_requests(): void
    {
        $staff = User::factory()->staff()->create(['Email' => 'staff1@ict.local']);
        $workstationRefresh = Document::factory()->create(['Title' => 'Workstation Refresh']);
        Document::factory()->create(['Title' => 'Returned Equipment Request']);
        Document::factory()->create(['Title' => 'External Vendor Service Request']);
        $workstationTask = Task::factory()->create([
            'Task_Description' => 'Prepare workstation refresh checklist.',
            'User_ID' => $staff->getKey(),
        ]);
        $workstationTask->documents()->attach($workstationRefresh);

        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseMissing('documents', ['Title' => 'Workstation Refresh']);
        $this->assertDatabaseMissing('documents', ['Title' => 'Returned Equipment Request']);
        $this->assertDatabaseMissing('documents', ['Title' => 'External Vendor Service Request']);
        $this->assertDatabaseMissing('tasks', [
            'Task_Description' => 'Prepare workstation refresh checklist.',
            'User_ID' => $staff->getKey(),
        ]);
    }

    public function test_inactive_accounts_cannot_sign_in_with_email(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('<html lang="en" data-bs-theme="dark">', false);
        $this->get('/')->assertRedirect(route('login'));

        $user = User::factory()->inactive()->create([
            'Email' => 'inactive@ict.local',
            'Password' => 'password',
        ]);

        $this->post(route('login.store'), [
            'Email' => $user->Email,
            'Password' => 'password',
        ])->assertRedirect();

        $this->assertFalse(Auth::check());
    }

    public function test_document_upload_and_admin_review_follow_type_status_rules(): void
    {
        Storage::fake('local');
        $staff = User::factory()->staff()->create();
        $admin = User::factory()->admin()->create();

        $uploadResponse = $this->actingAs($staff)->post(route('documents.store'), [
            'Title' => 'Staff information memo',
            'Types' => 'Internal Memo (Informational)',
            'Description' => 'Informational document.',
            'file' => UploadedFile::fake()->create('memo.pdf', 20, 'application/pdf'),
        ]);

        $informational = Document::query()->where('Title', 'Staff information memo')->firstOrFail();
        $uploadResponse->assertRedirect(route('documents.draft', $informational));
        $this->assertSame('Draft', $informational->Status);
        $this->assertSame($staff->getKey(), $informational->Uploaded_By);
        $this->assertDatabaseHas('user_document', [
            'User_ID' => $staff->getKey(),
            'Document_ID' => $informational->getKey(),
            'access_role' => 'Author',
        ]);
        Storage::disk('local')->assertExists($informational->File_Path);
        $this->actingAs($staff)->get(route('documents.draft', $informational))->assertOk();
        $this->actingAs($staff)->get(route('documents.show', $informational))->assertOk();
        $this->get(route('documents.download', $informational))->assertOk();

        $this->patch(route('documents.draft.submit', $informational))
            ->assertSessionHas('success', 'Document submitted for Admin review.');
        $this->assertDatabaseHas('documents', [
            'Document_ID' => $informational->getKey(),
            'Status' => 'Pending',
        ]);

        $this->actingAs($admin)->patch(route('admin.documents.review', $informational), [
            'decision' => 'approve',
        ])->assertSessionHas('success', 'Document Approved.');

        $this->assertDatabaseHas('documents', [
            'Document_ID' => $informational->getKey(),
            'Status' => 'Approved',
            'Approved_By' => $admin->getKey(),
        ]);

        $actionable = Document::factory()->create([
            'Title' => 'Actionable memo',
            'Types' => 'Internal Memo (Actionable)',
            'Status' => 'Pending',
        ]);

        $this->actingAs($admin)->patch(route('admin.documents.review', $actionable), [
            'decision' => 'approve',
        ])->assertSessionHas('success', 'Document Authorized.');

        $rejected = Document::factory()->create([
            'Title' => 'Returned letter',
            'Types' => 'External Letter',
            'Status' => 'Pending',
        ]);

        $this->actingAs($admin)->patch(route('admin.documents.review', $rejected), [
            'decision' => 'reject',
            'Revision_Notes' => 'Please correct the recipient details.',
        ])->assertSessionHas('success', 'Document rejected with revision notes.');

        $this->assertDatabaseHas('documents', [
            'Document_ID' => $rejected->getKey(),
            'Status' => 'Rejected',
            'Revision_Notes' => 'Please correct the recipient details.',
        ]);
    }

    public function test_document_upload_validates_type_and_saves_staff_external_letters_as_drafts(): void
    {
        $staff = User::factory()->staff()->create();

        $this->actingAs($staff)
            ->get(route('documents.create'))
            ->assertOk()
            ->assertSee('Scheduled Server / Network Maintenance Notice')
            ->assertSee('New Staff Account & Hardware Provisioning')
            ->assertSee('Custom Internal Memo');

        $this->from(route('documents.create'))->post(route('documents.store'), [
            'Title' => '',
            'Types' => 'Internal Memo (Informational)',
        ])->assertRedirect(route('documents.create'))
            ->assertSessionHasErrors('Title');

        $this->from(route('documents.create'))->post(route('documents.store'), [
            'Title' => 'Unsupported document',
            'Types' => 'Unsupported type',
        ])->assertRedirect(route('documents.create'))
            ->assertSessionHasErrors('Types');

        $this->assertDatabaseCount('documents', 0);

        $this->post(route('documents.store'), [
            'Title' => 'External ICT request',
            'Types' => 'External Letter',
        ])->assertRedirect();

        $document = Document::query()->where('Title', 'External ICT request')->firstOrFail();

        $this->assertSame('External Letter', $document->Types);
        $this->assertSame('Draft', $document->Status);
    }

    public function test_admin_document_creation_sets_approval_status_immediately(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post(route('documents.store'), [
            'Title' => 'Admin informational memo',
            'Types' => 'Internal Memo (Informational)',
        ])->assertRedirect();

        $informational = Document::query()->where('Title', 'Admin informational memo')->firstOrFail();
        $this->assertDatabaseHas('documents', [
            'Document_ID' => $informational->getKey(),
            'Status' => 'Approved',
            'Approved_By' => $admin->getKey(),
        ]);

        $this->post(route('documents.store'), [
            'Title' => 'Admin external letter',
            'Types' => 'External Letter',
        ])->assertRedirect();

        $external = Document::query()->where('Title', 'Admin external letter')->firstOrFail();
        $this->assertDatabaseHas('documents', [
            'Document_ID' => $external->getKey(),
            'Status' => 'Authorized',
            'Approved_By' => $admin->getKey(),
        ]);
    }

    public function test_admin_task_assignment_is_limited_to_authorized_documents_and_active_staff(): void
    {
        $admin = User::factory()->admin()->create();
        $staff = User::factory()->staff()->create();
        $authorized = Document::factory()->create([
            'Title' => 'Authorized memo',
            'Status' => 'Authorized',
        ]);
        $pending = Document::factory()->create([
            'Title' => 'Pending memo',
            'Status' => 'Pending',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.tasks.create'))
            ->assertOk()
            ->assertSee('Authorized memo')
            ->assertDontSee('Pending memo');

        $this->post(route('admin.tasks.store'), [
            'Document_ID' => $pending->getKey(),
            'User_ID' => $staff->getKey(),
            'Task_Description' => 'Invalid pending task.',
        ])->assertSessionHasErrors('Document_ID');
        $this->assertDatabaseCount('tasks', 0);

        $this->post(route('admin.tasks.store'), [
            'Document_ID' => $authorized->getKey(),
            'User_ID' => $staff->getKey(),
            'Task_Description' => 'Prepare the authorized memo work.',
        ])->assertRedirect(route('tasks.index'));

        $task = Task::query()->where('Task_Description', 'Prepare the authorized memo work.')->firstOrFail();
        $this->assertDatabaseHas('document_task', [
            'Document_ID' => $authorized->getKey(),
            'Task_ID' => $task->getKey(),
        ]);
        $this->assertDatabaseHas('user_document', [
            'User_ID' => $staff->getKey(),
            'Document_ID' => $authorized->getKey(),
            'access_role' => 'Assignee',
        ]);
    }

    public function test_draft_collaboration_comments_tasks_revision_and_read_only_transitions(): void
    {
        Storage::fake('local');
        $author = User::factory()->staff()->create();
        $collaborator = User::factory()->staff()->create();
        $inactiveStaff = User::factory()->staff()->inactive()->create();
        $outsider = User::factory()->staff()->create();
        $admin = User::factory()->admin()->create();
        Storage::disk('local')->put('documents/old-draft.pdf', 'old attachment');

        $document = Document::factory()->create([
            'Title' => 'Draft collaboration memo',
            'Status' => 'Draft',
            'File_Path' => 'documents/old-draft.pdf',
            'Uploaded_By' => $author->getKey(),
        ]);
        $document->users()->attach($author->getKey(), ['access_role' => 'Author']);

        $this->actingAs($author)->get(route('documents.draft', $document))
            ->assertOk()
            ->assertSee('Request Approval from Admin')
            ->assertSee($collaborator->Username)
            ->assertDontSee($inactiveStaff->Username);

        $this->post(route('documents.draft.collaborators', $document), [
            'User_ID' => $inactiveStaff->getKey(),
        ])->assertSessionHasErrors('User_ID');
        $this->post(route('documents.draft.collaborators', $document), [
            'User_ID' => $collaborator->getKey(),
        ])->assertSessionHas('success', 'Staff collaborator added.');
        $this->assertDatabaseHas('user_document', [
            'User_ID' => $collaborator->getKey(),
            'Document_ID' => $document->getKey(),
            'access_role' => 'Collaborator',
        ]);

        $this->actingAs($outsider)->get(route('documents.draft', $document))->assertForbidden();
        $this->get(route('documents.show', $document))->assertForbidden();
        $this->get(route('documents.download', $document))->assertForbidden();
        $this->get(route('documents.index'))->assertDontSee($document->Title);
        $this->actingAs($admin)->get(route('documents.draft', $document))->assertForbidden();

        $this->actingAs($collaborator)->get(route('documents.draft', $document))
            ->assertOk()
            ->assertDontSee('Request Approval from Admin');

        $this->patch(route('documents.draft.file', $document), [
            'file' => UploadedFile::fake()->create('replacement.pdf', 30, 'application/pdf'),
        ])->assertSessionHas('success', 'Draft attachment replaced.');
        $document->refresh();
        $this->assertNotSame('documents/old-draft.pdf', $document->File_Path);
        Storage::disk('local')->assertMissing('documents/old-draft.pdf');
        Storage::disk('local')->assertExists($document->File_Path);

        $this->post(route('documents.draft.tasks.store', $document), [
            'Task_Description' => 'Check the memo wording.',
        ])->assertSessionHas('success', 'Draft task added.');
        $task = Task::query()->where('Task_Description', 'Check the memo wording.')->firstOrFail();
        $this->assertSame($collaborator->getKey(), $task->User_ID);
        $this->assertDatabaseHas('document_task', [
            'Document_ID' => $document->getKey(),
            'Task_ID' => $task->getKey(),
        ]);

        $this->post(route('documents.draft.comments.store', $document), [
            'Message' => 'Please check the opening paragraph.',
        ])->assertSessionHas('success', 'Comment posted.');
        $comment = DocumentComment::query()->firstOrFail();
        $this->assertSame($document->getKey(), $comment->Document_ID);
        $this->assertSame($collaborator->getKey(), $comment->User_ID);
        $this->get(route('documents.draft.comments.index', ['document' => $document, 'after' => 0]))
            ->assertOk()
            ->assertJsonPath('0.message', 'Please check the opening paragraph.');

        $this->patch(route('documents.draft.submit', $document))->assertForbidden();
        $this->actingAs($author)->patch(route('documents.draft.submit', $document))
            ->assertSessionHas('success', 'Document submitted for Admin review.');
        $this->actingAs($collaborator)->post(route('documents.draft.comments.store', $document), [
            'Message' => 'Late change.',
        ])->assertUnprocessable();
        $this->post(route('documents.draft.tasks.store', $document), [
            'Task_Description' => 'Late draft task.',
        ])->assertUnprocessable();

        $this->actingAs($admin)->patch(route('admin.documents.review', $document), [
            'decision' => 'reject',
            'Revision_Notes' => 'Please clarify the timeline.',
        ])->assertSessionHas('success');
        $this->actingAs($author)->get(route('documents.draft', $document))
            ->assertOk()
            ->assertSee('Please clarify the timeline.');
        $this->patch(route('documents.draft.submit', $document))
            ->assertSessionHas('success', 'Document submitted for Admin review.');
        $this->actingAs($admin)->patch(route('admin.documents.review', $document), [
            'decision' => 'approve',
        ])->assertSessionHas('success', 'Document Approved.');

        $this->actingAs($collaborator)->get(route('documents.draft', $document))
            ->assertOk()
            ->assertSee('read-only official document');
        $this->post(route('documents.draft.comments.store', $document), [
            'Message' => 'Official version change.',
        ])->assertUnprocessable();
        $this->patch(route('tasks.status', $task), ['Status' => 'In Progress'])
            ->assertRedirect();
    }

    public function test_document_ownership_tabs_preserve_search_and_status_filters(): void
    {
        $staff = User::factory()->staff()->create();
        $otherStaff = User::factory()->staff()->create();
        $mine = Document::factory()->create([
            'Title' => 'Network maintenance checklist',
            'Status' => 'Pending',
            'Uploaded_By' => $staff->getKey(),
        ]);
        Document::factory()->create([
            'Title' => 'Older internal memo',
            'Status' => 'Approved',
            'Uploaded_By' => $staff->getKey(),
        ]);
        $other = Document::factory()->create([
            'Title' => 'Network access request',
            'Status' => 'Pending',
            'Uploaded_By' => $otherStaff->getKey(),
        ]);
        $other->users()->attach($staff->getKey(), ['access_role' => 'Viewer']);

        $this->actingAs($staff)
            ->get(route('documents.index', [
                'tab' => 'mine',
                'status' => 'Pending',
                'search' => 'Network',
            ]))
            ->assertOk()
            ->assertSee('id="themeToggle"', false)
            ->assertSee($mine->Title)
            ->assertDontSee($other->Title)
            ->assertSee('My Documents')
            ->assertSee('Other Documents')
            ->assertSee('All Documents');

        $this->get(route('documents.index', [
            'tab' => 'others',
            'status' => 'Pending',
            'search' => 'Network',
        ]))
            ->assertSee($other->Title)
            ->assertDontSee($mine->Title);

        $this->get(route('documents.index', ['tab' => 'all']))
            ->assertSee($mine->Title)
            ->assertSee($other->Title);
    }

    public function test_document_id_filter_disambiguates_identical_titles(): void
    {
        $staff = User::factory()->staff()->create();
        $title = 'Scheduled Server Maintenance Notice';
        $firstDocument = Document::factory()->create([
            'Title' => $title,
            'Status' => 'Pending',
            'Uploaded_By' => $staff->getKey(),
        ]);
        $secondDocument = Document::factory()->create([
            'Title' => $title,
            'Types' => 'Internal Memo (Actionable)',
            'Status' => 'Pending',
            'Uploaded_By' => $staff->getKey(),
        ]);

        $this->actingAs($staff)
            ->get(route('documents.index', [
                'tab' => 'mine',
                'status' => 'Pending',
                'search' => 'Maintenance',
                'document_id' => $secondDocument->getKey(),
            ]))
            ->assertOk()
            ->assertSee('id="documentId"', false)
            ->assertSee('<span class="document-id-pill">#'.$secondDocument->getKey().'</span>', false)
            ->assertDontSee('<span class="document-id-pill">#'.$firstDocument->getKey().'</span>', false)
            ->assertSee($secondDocument->Types)
            ->assertSee($staff->Username)
            ->assertSee('Created / updated');

        $this->get(route('documents.index', ['document_id' => 0]))
            ->assertSessionHasErrors('document_id');
    }

    public function test_staff_can_request_access_to_restricted_documents_and_author_can_approve(): void
    {
        $requester = User::factory()->staff()->create();
        $author = User::factory()->staff()->create();
        $admin = User::factory()->admin()->create();
        $document = Document::factory()->create([
            'Title' => 'Restricted ICT maintenance plan',
            'Description' => 'Private details about the network.',
            'Status' => 'Pending',
            'Uploaded_By' => $author->getKey(),
            'File_Path' => 'documents/private-maintenance.pdf',
        ]);

        $this->actingAs($requester)
            ->get(route('documents.index', ['tab' => 'others']))
            ->assertOk()
            ->assertSee($document->Title)
            ->assertSee($document->Types)
            ->assertSee($author->Username)
            ->assertSee('Request Access')
            ->assertDontSee($document->Description)
            ->assertDontSee('href="'.route('documents.show', $document).'"', false)
            ->assertDontSee('href="'.route('documents.download', $document).'"', false)
            ->assertDontSee($document->File_Path);

        $requestPayload = ['Reason' => 'I need this plan for assigned work.'];
        $this->post(route('documents.access-requests.store', $document), $requestPayload)
            ->assertSessionHas('success', 'Document access requested.');
        $this->post(route('documents.access-requests.store', $document), $requestPayload)
            ->assertSessionHas('success', 'Your access request is already pending.');
        $this->assertDatabaseCount('document_access_requests', 1);
        $this->assertDatabaseHas('document_access_requests', [
            'Document_ID' => $document->getKey(),
            'Requester_ID' => $requester->getKey(),
            'Reason' => $requestPayload['Reason'],
            'Status' => 'Pending',
        ]);

        $this->actingAs($author)
            ->get(route('documents.index'))
            ->assertOk()
            ->assertSee('Incoming access requests')
            ->assertSee($requester->Username)
            ->assertSee($requestPayload['Reason'])
            ->assertSee('Approve')
            ->assertSee('Reject');

        $accessRequest = DocumentAccessRequest::query()->firstOrFail();
        $this->patch(route('document-access-requests.handle', $accessRequest), [
            'decision' => 'approve',
        ])->assertSessionHas('success', 'Document access approved.');
        $this->assertDatabaseHas('document_access_requests', [
            'Request_ID' => $accessRequest->getKey(),
            'Status' => 'Approved',
            'Handled_By' => $author->getKey(),
        ]);
        $this->assertDatabaseHas('user_document', [
            'Document_ID' => $document->getKey(),
            'User_ID' => $requester->getKey(),
            'access_role' => 'Viewer',
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'User_ID' => $author->getKey(),
            'Action' => 'Document Access Approve',
        ]);
        $this->actingAs($requester)->get(route('documents.show', $document))->assertOk();

        $rejectedRequester = User::factory()->staff()->create();
        $rejectedDocument = Document::factory()->create([
            'Title' => 'Another restricted memo',
            'Status' => 'Pending',
            'Uploaded_By' => $author->getKey(),
        ]);
        $this->actingAs($rejectedRequester)
            ->post(route('documents.access-requests.store', $rejectedDocument))
            ->assertSessionHas('success', 'Document access requested.');
        $rejectedRequest = DocumentAccessRequest::query()
            ->where('Document_ID', $rejectedDocument->getKey())
            ->firstOrFail();

        $this->actingAs($admin)->patch(route('document-access-requests.handle', $rejectedRequest), [
            'decision' => 'reject',
        ])->assertSessionHas('success', 'Document access rejected.');
        $this->assertDatabaseHas('document_access_requests', [
            'Request_ID' => $rejectedRequest->getKey(),
            'Status' => 'Rejected',
            'Handled_By' => $admin->getKey(),
        ]);
        $this->assertDatabaseMissing('user_document', [
            'Document_ID' => $rejectedDocument->getKey(),
            'User_ID' => $rejectedRequester->getKey(),
        ]);
    }

    public function test_tasks_can_be_searched_by_description_or_linked_document(): void
    {
        $staff = User::factory()->staff()->create();
        $otherStaff = User::factory()->staff()->create();
        $document = Document::factory()->create([
            'Title' => 'Server upgrade schedule',
            'Uploaded_By' => $staff->getKey(),
        ]);
        $otherDocument = Document::factory()->create([
            'Title' => 'Private staff document',
            'Uploaded_By' => $otherStaff->getKey(),
        ]);
        $task = Task::factory()->create([
            'Task_Description' => 'Coordinate the server rollout',
            'Status' => 'Assigned',
            'User_ID' => $staff->getKey(),
        ]);
        $task->documents()->attach($document->getKey());
        $otherTask = Task::factory()->create([
            'Task_Description' => 'Review another staff task',
            'User_ID' => $otherStaff->getKey(),
        ]);
        $otherTask->documents()->attach($otherDocument->getKey());

        $this->actingAs($staff)
            ->get(route('tasks.index', [
                'search' => 'Server upgrade schedule',
                'status' => 'Assigned',
                'document_id' => $document->getKey(),
            ]))
            ->assertOk()
            ->assertSee($task->Task_Description)
            ->assertSee($document->Title)
            ->assertSee(route('documents.show', $document))
            ->assertDontSee($otherTask->Task_Description);

        $this->get(route('tasks.index', ['search' => 'Coordinate the server rollout']))
            ->assertSee($task->Task_Description);
    }

    public function test_task_document_choices_and_filter_distinguish_duplicate_titles(): void
    {
        $staff = User::factory()->staff()->create();
        $admin = User::factory()->admin()->create();
        $documents = Document::factory()->count(2)->create([
            'Title' => 'Equipment request',
            'Status' => 'Authorized',
            'Uploaded_By' => $staff->getKey(),
        ]);
        [$first, $second] = $documents->all();
        $firstTask = Task::factory()->create(['Task_Description' => 'First task', 'User_ID' => $staff->getKey()]);
        $secondTask = Task::factory()->create(['Task_Description' => 'Second task', 'User_ID' => $staff->getKey()]);
        $firstTask->documents()->attach($first);
        $secondTask->documents()->attach($second);

        $firstLabel = "#{$first->getKey()} - Equipment request";
        $secondLabel = "#{$second->getKey()} - Equipment request";

        $this->actingAs($staff)->get(route('tasks.index'))
            ->assertOk()->assertSee($firstLabel)->assertSee($secondLabel);
        $this->get(route('tasks.index', ['document_id' => $second->getKey()]))
            ->assertOk()->assertSee('Second task')->assertDontSee('First task');
        $this->get(route('tasks.create'))->assertOk()
            ->assertSee("{$firstLabel} (Authorized)")
            ->assertSee("{$secondLabel} (Authorized)");
        $this->get(route('tasks.show', $secondTask))->assertOk()->assertSee($secondLabel);

        $this->actingAs($admin)->get(route('tasks.index'))
            ->assertOk()
            ->assertSee("{$firstLabel} ({$first->Types})")
            ->assertSee("{$secondLabel} ({$second->Types})");
        $this->get(route('admin.tasks.create'))->assertOk()
            ->assertSee("{$firstLabel} ({$first->Types})")
            ->assertSee("{$secondLabel} ({$second->Types})");
        $this->post(route('admin.tasks.store'), [
            'Document_ID' => $second->getKey(),
            'User_ID' => $staff->getKey(),
            'Task_Description' => 'Assign the second document',
        ])->assertRedirect(route('tasks.index'));
        $assignedTask = Task::query()->where('Task_Description', 'Assign the second document')->firstOrFail();
        $this->assertDatabaseHas('document_task', [
            'Task_ID' => $assignedTask->getKey(),
            'Document_ID' => $second->getKey(),
        ]);
        $this->assertDatabaseMissing('document_task', [
            'Task_ID' => $assignedTask->getKey(),
            'Document_ID' => $first->getKey(),
        ]);
    }

    public function test_staff_task_visibility_requires_ownership_or_explicit_document_access(): void
    {
        $staff = User::factory()->staff()->create();
        $author = User::factory()->staff()->create();
        $publicDocument = Document::factory()->create([
            'Title' => 'Public information memo',
            'Types' => 'Internal Memo (Informational)',
            'Status' => 'Approved',
            'Uploaded_By' => $author->getKey(),
        ]);
        $restrictedDocument = Document::factory()->create([
            'Title' => 'Restricted actionable memo',
            'Types' => 'Internal Memo (Actionable)',
            'Status' => 'Authorized',
            'Uploaded_By' => $author->getKey(),
        ]);
        $publicTask = Task::factory()->create([
            'Task_Description' => 'Another user public memo task.',
            'User_ID' => $author->getKey(),
        ]);
        $publicTask->documents()->attach($publicDocument->getKey());
        $restrictedTask = Task::factory()->create([
            'Task_Description' => 'Another user restricted memo task.',
            'User_ID' => $author->getKey(),
        ]);
        $restrictedTask->documents()->attach($restrictedDocument->getKey());

        $this->actingAs($staff)
            ->get(route('tasks.index'))
            ->assertOk()
            ->assertDontSee($publicTask->Task_Description)
            ->assertDontSee($restrictedTask->Task_Description);
        $this->get(route('tasks.show', $publicTask))->assertForbidden();
        $this->get(route('documents.show', $publicDocument))
            ->assertOk()
            ->assertDontSee($publicTask->Task_Description);

        $restrictedDocument->users()->attach($staff->getKey(), ['access_role' => 'Viewer']);
        $this->get(route('tasks.index'))
            ->assertSee($restrictedTask->Task_Description)
            ->assertDontSee($publicTask->Task_Description);
        $this->get(route('tasks.show', $restrictedTask))->assertOk();
    }

    public function test_staff_can_self_assign_and_progress_tasks_for_admin_verification(): void
    {
        $staff = User::factory()->staff()->create();
        $otherStaff = User::factory()->staff()->create();
        $admin = User::factory()->admin()->create();
        $ownedDocument = Document::factory()->create([
            'Title' => 'Staff-owned memo',
            'Uploaded_By' => $staff->getKey(),
        ]);
        $linkedDocument = Document::factory()->create([
            'Title' => 'Shared ICT memo',
            'Uploaded_By' => $otherStaff->getKey(),
        ]);
        $linkedDocument->users()->attach($staff->getKey());
        $privateDocument = Document::factory()->create([
            'Title' => 'Private staff memo',
            'Uploaded_By' => $otherStaff->getKey(),
        ]);

        $this->actingAs($staff)->get(route('documents.index'))->assertOk();
        $this->get(route('documents.create'))->assertOk();
        $this->get(route('tasks.index'))->assertOk();
        $this->get(route('tasks.create'))
            ->assertOk()
            ->assertSee($ownedDocument->Title)
            ->assertSee($linkedDocument->Title)
            ->assertDontSee($privateDocument->Title);

        $this->actingAs($staff)->post(route('tasks.store'), [
            'Task_Description' => 'Missing document link.',
        ])->assertSessionHasErrors('document_id');

        $this->actingAs($staff)->post(route('tasks.store'), [
            'Task_Description' => 'Personal ICT follow-up.',
            'document_id' => $ownedDocument->getKey(),
        ])->assertRedirect(route('tasks.index'));

        $task = Task::query()->where('Task_Description', 'Personal ICT follow-up.')->firstOrFail();
        $this->assertSame($staff->getKey(), $task->User_ID);
        $this->assertSame('Assigned', $task->Status);
        $this->assertDatabaseHas('document_task', [
            'Document_ID' => $ownedDocument->getKey(),
            'Task_ID' => $task->getKey(),
        ]);
        $this->get(route('tasks.show', $task))->assertOk();

        $this->post(route('tasks.store'), [
            'Task_Description' => 'Task for a shared memo.',
            'document_id' => $linkedDocument->getKey(),
        ])->assertRedirect(route('tasks.index'));

        $this->post(route('tasks.store'), [
            'Task_Description' => 'Task for another staff member private memo.',
            'document_id' => $privateDocument->getKey(),
        ])->assertForbidden();

        $this->actingAs($otherStaff)->patch(route('tasks.status', $task), [
            'Status' => 'In Progress',
        ])->assertForbidden();

        $this->actingAs($staff)->patch(route('tasks.status', $task), [
            'Status' => 'In Progress',
        ])->assertRedirect();
        $this->patch(route('tasks.status', $task), [
            'Status' => 'Completed',
        ])->assertRedirect();

        $this->actingAs($admin)->patch(route('admin.tasks.verify', $task))
            ->assertSessionHas('success', 'Task verified.');

        $this->assertDatabaseHas('tasks', [
            'Task_ID' => $task->getKey(),
            'Status' => 'Verified',
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'User_ID' => $admin->getKey(),
            'Action' => 'Task Verify',
        ]);
    }

    public function test_admin_can_create_users_and_all_baseline_pages_render(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post(route('admin.users.store'), [
            'Username' => 'new-staff',
            'Email' => 'new-staff@ict.local',
            'Password' => 'password',
            'Password_confirmation' => 'password',
            'Role' => 'Staff',
            'Status' => 'Active',
        ])->assertRedirect(route('admin.users.index'));

        $this->assertDatabaseHas('users', [
            'Email' => 'new-staff@ict.local',
            'Role' => 'Staff',
            'Status' => 'Active',
        ]);

        $managedUser = User::query()->where('Email', 'new-staff@ict.local')->firstOrFail();
        $this->get(route('admin.users.create'))->assertOk();
        $this->get(route('admin.users.edit', $managedUser))->assertOk();
        $this->put(route('admin.users.update', $managedUser), [
            'Username' => $managedUser->Username,
            'Email' => $managedUser->Email,
            'Role' => 'Staff',
            'Status' => 'Inactive',
        ])->assertRedirect(route('admin.users.index'));

        $this->assertDatabaseHas('users', [
            'User_ID' => $managedUser->getKey(),
            'Status' => 'Inactive',
        ]);

        foreach ([
            'dashboard',
            'documents.index',
            'documents.create',
            'tasks.index',
            'admin.users.index',
            'admin.documents.pending',
            'admin.tasks.create',
            'admin.activity-logs.index',
            'admin.reports.index',
        ] as $routeName) {
            $this->get(route($routeName))->assertOk();
        }

        $staff = User::factory()->staff()->create();
        $this->actingAs($staff)->get(route('admin.users.index'))->assertForbidden();
        $this->actingAs($admin)->post(route('logout'))->assertRedirect(route('login'));
    }

    public function test_admin_can_manage_staff_viewer_access_without_overwriting_other_roles(): void
    {
        $admin = User::factory()->admin()->create();
        $staff = User::factory()->staff()->create();
        $authorDocument = Document::factory()->create(['Uploaded_By' => $staff->getKey()]);
        $viewerDocument = Document::factory()->create();
        $newViewerDocument = Document::factory()->create();
        $authorDocument->users()->attach($staff->getKey(), ['access_role' => 'Author']);
        $viewerDocument->users()->attach($staff->getKey(), ['access_role' => 'Viewer']);

        $this->actingAs($admin)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('Manage Access')
            ->assertSee('Manage document access')
            ->assertSee($newViewerDocument->Title);

        $this->put(route('admin.users.documents.update', $staff), [
            'documents' => [$newViewerDocument->getKey()],
        ])->assertRedirect(route('admin.users.index'));

        $this->assertDatabaseHas('user_document', [
            'User_ID' => $staff->getKey(),
            'Document_ID' => $authorDocument->getKey(),
            'access_role' => 'Author',
        ]);
        $this->assertDatabaseMissing('user_document', [
            'User_ID' => $staff->getKey(),
            'Document_ID' => $viewerDocument->getKey(),
        ]);
        $this->assertDatabaseHas('user_document', [
            'User_ID' => $staff->getKey(),
            'Document_ID' => $newViewerDocument->getKey(),
            'access_role' => 'Viewer',
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'User_ID' => $admin->getKey(),
            'Action' => 'User Document Access Update',
        ]);
    }
}
