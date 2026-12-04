<?php

namespace App\Http\Controllers;

use App\Http\Requests\Admin\StoreTaskRequest;
use App\Http\Requests\UpdateTaskStatusRequest;
use App\Models\ActivityLog;
use App\Models\Document;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class TaskController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $filters = $request->validate([
            'status' => ['nullable', 'in:Assigned,In Progress,Completed,Verified'],
            'search' => ['nullable', 'string', 'max:255'],
            'document_id' => ['nullable', 'integer', 'exists:documents,Document_ID'],
        ]);

        $tasks = Task::query()
            ->with([
                'assignedUser',
                'documents' => function ($query) use ($user): void {
                    if ($user->isStaff()) {
                        $query->accessibleTo($user);
                    }
                },
            ])
            ->when($user->isStaff(), function (Builder $query) use ($user): void {
                $query->where(function (Builder $visibleTasks) use ($user): void {
                    $visibleTasks->where('User_ID', $user->getKey())
                        ->orWhereHas('documents', function (Builder $documents) use ($user): void {
                            $documents->whereHas('users', function (Builder $users) use ($user): void {
                                $users->where('users.User_ID', $user->getKey());
                            });
                        });
                });
            })
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('Status', $status))
            ->when($filters['document_id'] ?? null, function (Builder $query, int|string $documentId) use ($user): void {
                $query->whereHas('documents', function (Builder $documents) use ($documentId, $user): void {
                    $documents->whereKey($documentId);
                    if ($user->isStaff()) {
                        $documents->accessibleTo($user);
                    }
                });
            })
            ->when($filters['search'] ?? null, function (Builder $query, string $search) use ($user): void {
                $query->where(function (Builder $query) use ($search, $user): void {
                    $query->where('Task_Description', 'like', "%{$search}%")
                        ->orWhereHas('documents', function (Builder $documents) use ($search, $user): void {
                            $documents->where('Title', 'like', "%{$search}%");
                            if ($user->isStaff()) {
                                $documents->accessibleTo($user);
                            }
                        });
                });
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('tasks.index', [
            'tasks' => $tasks,
            'status' => $filters['status'] ?? null,
            'search' => $filters['search'] ?? '',
            'documentId' => $filters['document_id'] ?? '',
            'filterDocuments' => $user->isAdmin()
                ? Document::query()->orderBy('Title')->get()
                : $this->accessibleDocumentsFor($user)->orderBy('Title')->get(),
            'documents' => $user->isAdmin()
                ? Document::query()->where('Status', 'Authorized')->orderBy('Title')->get()
                : collect(),
            'staff' => $user->isAdmin()
                ? User::query()->staff()->active()->orderBy('Username')->get()
                : collect(),
        ]);
    }

    public function show(Request $request, Task $task): View
    {
        $user = $request->user();
        abort_unless(
            $user->isAdmin()
                || (int) $task->User_ID === (int) $user->getKey()
                || $task->documents()->whereHas('users', function (Builder $users) use ($user): void {
                    $users->where('users.User_ID', $user->getKey());
                })->exists(),
            403
        );

        return view('tasks.show', [
            'task' => $task->load([
                'assignedUser',
                'documents' => function ($documents) use ($user): void {
                    if ($user->isStaff()) {
                        $documents->accessibleTo($user);
                    }
                },
            ]),
        ]);
    }

    public function createSelf(Request $request): View
    {
        return view('tasks.create', [
            'documents' => $this->accessibleDocumentsFor($request->user())
                ->orderBy('Title')
                ->get(),
        ]);
    }

    public function storeSelf(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'Task_Description' => ['required', 'string', 'max:10000'],
            'document_id' => ['required', 'exists:documents,Document_ID'],
        ]);
        $user = $request->user();

        DB::transaction(function () use ($data, $user): void {
            $document = $this->accessibleDocumentsFor($user)
                ->whereKey($data['document_id'])
                ->lockForUpdate()
                ->first();

            abort_unless(
                $document,
                403,
                'You can only create tasks for documents you can access.'
            );

            $task = Task::query()->create([
                'Task_Description' => $data['Task_Description'],
                'Status' => 'Assigned',
                'User_ID' => $user->getKey(),
            ]);
            $task->documents()->attach($document->getKey());

            ActivityLog::record(
                $user,
                'Task Create',
                "Created self-assigned task #{$task->getKey()} for document #{$document->getKey()}."
            );
        });

        return redirect()->route('tasks.index')->with('success', 'Self-assigned task created.');
    }

    public function createAssigned(): View
    {
        return view('admin.tasks.create', [
            'documents' => Document::query()
                ->where('Status', 'Authorized')
                ->orderBy('Title')
                ->get(),
            'staff' => User::query()->staff()->active()->orderBy('Username')->get(),
        ]);
    }

    public function storeAssigned(StoreTaskRequest $request): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($data, $request): void {
            $document = Document::query()
                ->whereKey($data['Document_ID'])
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless($document->Status === 'Authorized', 422, 'Tasks can only be assigned to authorized documents.');
            $assignee = User::query()
                ->whereKey($data['User_ID'])
                ->where('Role', 'Staff')
                ->where('Status', 'Active')
                ->lockForUpdate()
                ->firstOrFail();

            $task = Task::query()->create([
                'Task_Description' => $data['Task_Description'],
                'Status' => 'Assigned',
                'User_ID' => $assignee->getKey(),
            ]);
            $task->documents()->attach($document->getKey());
            if (! $document->users()->whereKey($assignee->getKey())->exists()) {
                $document->users()->attach($assignee->getKey(), ['access_role' => 'Assignee']);
            }

            ActivityLog::record(
                $request->user(),
                'Task Assign',
                "Assigned task #{$task->getKey()} to {$assignee->Username} for document #{$document->getKey()}."
            );
        });

        return redirect()->route('tasks.index')->with('success', 'Task assigned.');
    }

    public function updateStatus(UpdateTaskStatusRequest $request, Task $task): RedirectResponse
    {
        $next = $request->validated('Status');

        DB::transaction(function () use ($task, $next, $request): void {
            $task = Task::query()->whereKey($task->getKey())->lockForUpdate()->firstOrFail();
            abort_unless((int) $task->User_ID === (int) $request->user()->getKey(), 403);

            $allowedNext = match ($task->Status) {
                'Assigned' => 'In Progress',
                'In Progress' => 'Completed',
                default => null,
            };
            abort_unless($next === $allowedNext, 422, 'That task status transition is not allowed.');

            $task->update(['Status' => $next]);
            ActivityLog::record(
                $request->user(),
                'Task Update',
                "Task #{$task->getKey()} changed to {$next}."
            );
        });

        return back()->with('success', "Task marked {$next}.");
    }

    public function verify(Request $request, Task $task): RedirectResponse
    {
        DB::transaction(function () use ($task, $request): void {
            $task = Task::query()->whereKey($task->getKey())->lockForUpdate()->firstOrFail();
            abort_unless($task->Status === 'Completed', 422, 'Only completed tasks can be verified.');

            $task->update(['Status' => 'Verified']);
            ActivityLog::record(
                $request->user(),
                'Task Verify',
                "Task #{$task->getKey()} was verified."
            );
        });

        return back()->with('success', 'Task verified.');
    }

    private function accessibleDocumentsFor(User $user): Builder
    {
        return Document::query()->where(function (Builder $documents) use ($user): void {
            $documents->where('Uploaded_By', $user->getKey())
                ->orWhereHas('users', function (Builder $users) use ($user): void {
                    $users->where('users.User_ID', $user->getKey());
                });
        });
    }
}
