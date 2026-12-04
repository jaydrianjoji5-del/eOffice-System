@extends('layouts.app')
@section('title', 'Tasks')
@section('content')
    <div class="page-heading">
        <div>
            <div class="eyebrow mb-2">Workflow</div>
            <h1>Tasks</h1>
            <p class="mb-0">Follow assignments from Assigned through Verified.</p>
        </div>
        @if(auth()->user()->isAdmin())
            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#assignTaskModal">
                <i class="bi bi-plus-lg me-1"></i>Assign task
            </button>
        @else
            <a href="{{ route('tasks.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Create self-assigned task</a>
        @endif
    </div>

    <section class="card shadow-sm border-0">
        <div class="card-body">
            @php
                $taskStatuses = ['', 'Assigned', 'In Progress', 'Completed', 'Verified'];
            @endphp
            <nav class="filter-pill-tabs mb-3" aria-label="Filter tasks by status">
                @foreach($taskStatuses as $taskStatus)
                    @php
                        $statusQuery = request()->except(['page', 'status']);
                        if ($taskStatus !== '') {
                            $statusQuery['status'] = $taskStatus;
                        }
                        $statusLabel = $taskStatus === '' ? 'All' : $taskStatus;
                    @endphp
                    <a class="filter-pill-tab @if(($status ?? '') === $taskStatus) active @endif"
                       href="{{ route('tasks.index', $statusQuery) }}"
                       @if(($status ?? '') === $taskStatus) aria-current="page" @endif>
                        {{ $statusLabel }}
                    </a>
                @endforeach
            </nav>

            <form method="GET" action="{{ route('tasks.index') }}" class="row g-3 align-items-end mb-4">
                @if($status)
                    <input type="hidden" name="status" value="{{ $status }}">
                @endif
                <div class="col-md-6 col-xl-5">
                    <label class="form-label" for="taskSearch">Search tasks and documents</label>
                    <input id="taskSearch" type="search" name="search" class="form-control" value="{{ $search }}" placeholder="Task description or document title">
                </div>
                <div class="col-md-4 col-xl-4">
                    <label class="form-label" for="taskDocument">Document</label>
                    <select id="taskDocument" name="document_id" class="form-select">
                        <option value="">All documents</option>
                        @foreach($filterDocuments as $document)
                            <option value="{{ $document->getKey() }}" @selected((string) $documentId === (string) $document->getKey())>#{{ $document->getKey() }} - {{ $document->Title }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-md-auto d-flex flex-column flex-sm-row gap-2">
                    <button class="btn btn-primary" type="submit">Apply</button>
                    <a class="btn btn-outline-secondary" href="{{ route('tasks.index', $status ? ['status' => $status] : []) }}">Clear</a>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr><th>Task</th><th>Linked documents</th>@if(auth()->user()->isAdmin())<th>Assigned staff</th>@endif<th>Status</th><th>Updated</th><th></th></tr>
                    </thead>
                    <tbody>
                    @forelse($tasks as $task)
                        <tr>
                            <td><a href="{{ route('tasks.show', $task) }}" class="fw-semibold text-decoration-none">{{ $task->Task_Description }}</a></td>
                            <td>
                                <div class="d-flex flex-wrap gap-2">
                                    @forelse($task->documents as $document)
                                        <a class="document-link-pill" href="{{ route('documents.show', $document) }}">
                                            <i class="bi bi-file-earmark-text" aria-hidden="true"></i>#{{ $document->getKey() }} - {{ $document->Title }}
                                        </a>
                                    @empty
                                        <span class="text-secondary">—</span>
                                    @endforelse
                                </div>
                            </td>
                            @if(auth()->user()->isAdmin())<td>{{ $task->assignedUser->Username }}</td>@endif
                            <td class="text-nowrap"><x-status-badge :status="$task->Status" /></td>
                            <td>{{ $task->updated_at->format('M j, Y') }}</td>
                            <td class="text-nowrap">
                                @if(auth()->user()->isStaff() && $task->Status === 'Assigned')
                                    <form method="POST" action="{{ route('tasks.status', $task) }}">@csrf @method('PATCH')<input type="hidden" name="Status" value="In Progress"><button class="btn btn-sm btn-outline-primary">Start</button></form>
                                @elseif(auth()->user()->isStaff() && $task->Status === 'In Progress')
                                    <form method="POST" action="{{ route('tasks.status', $task) }}">@csrf @method('PATCH')<input type="hidden" name="Status" value="Completed"><button class="btn btn-sm btn-outline-success">Complete</button></form>
                                @elseif(auth()->user()->isAdmin() && $task->Status === 'Completed')
                                    <form method="POST" action="{{ route('admin.tasks.verify', $task) }}">@csrf @method('PATCH')<button class="btn btn-sm btn-outline-success">Verify</button></form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="{{ auth()->user()->isAdmin() ? 6 : 5 }}" class="text-center text-secondary py-4">No tasks match these filters.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-3">{{ $tasks->links('pagination::bootstrap-5') }}</div>
        </div>
    </section>

    @if(auth()->user()->isAdmin())
        <div class="modal fade" id="assignTaskModal" tabindex="-1" aria-labelledby="assignTaskModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-centered">
                <div class="modal-content">
                    <form method="POST" action="{{ route('admin.tasks.store') }}">
                        @csrf
                        <div class="modal-header">
                            <h2 class="modal-title fs-5" id="assignTaskModalLabel">Assign a task</h2>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                            <div class="mb-3">
                                <label class="form-label" for="Document_ID">Authorized document *</label>
                                <select id="Document_ID" name="Document_ID" class="form-select" required>
                                    <option value="">Select an authorized document</option>
                                    @foreach($documents as $document)
                                        <option value="{{ $document->getKey() }}" @selected(old('Document_ID') == $document->getKey())>#{{ $document->getKey() }} - {{ $document->Title }} ({{ $document->Types }})</option>
                                    @endforeach
                                </select>
                                @if($documents->isEmpty())<div class="form-text text-danger">No authorized documents are currently available.</div>@endif
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="User_ID">Active staff member *</label>
                                <select id="User_ID" name="User_ID" class="form-select" required>
                                    <option value="">Select a staff member</option>
                                    @foreach($staff as $member)
                                        <option value="{{ $member->getKey() }}" @selected(old('User_ID') == $member->getKey())>{{ $member->Username }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="form-label" for="Task_Description">Task description *</label>
                                <textarea id="Task_Description" name="Task_Description" class="form-control" rows="3" maxlength="10000" required>{{ old('Task_Description') }}</textarea>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <a href="{{ route('admin.tasks.create') }}" class="btn btn-outline-secondary me-auto">Open full form</a>
                            <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-primary" @disabled($documents->isEmpty() || $staff->isEmpty())>Assign task</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif
@endsection
