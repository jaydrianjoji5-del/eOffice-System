@extends('layouts.app')
@section('title', $document->Title)
@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
        <div>
            <div class="text-secondary small">Document #{{ $document->getKey() }}</div>
            <h1 class="h3 mb-2">{{ $document->Title }}</h1>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <span class="text-secondary">{{ $document->Types }}</span>
                <x-status-badge :status="$document->Status" />
            </div>
        </div>
        <a href="{{ route('documents.index') }}" class="btn btn-outline-secondary">Back to documents</a>
    </div>

    @if(auth()->user()->isStaff() && $document->users()->whereKey(auth()->id())->wherePivotIn('access_role', ['Author', 'Collaborator'])->exists())
        <div class="mb-4">
            <a href="{{ route('documents.draft', $document) }}" class="btn btn-primary">
                <i class="bi bi-pencil-square me-1"></i>
                {{ in_array($document->Status, ['Draft', 'Rejected'], true) ? 'Open drafting workspace' : 'Open official workspace' }}
            </a>
        </div>
    @endif

    @if($document->Revision_Notes)
        <div class="alert alert-warning"><strong>Revision notes:</strong> {{ $document->Revision_Notes }}</div>
    @endif

    <div class="row g-4">
        <div class="col-lg-7">
            <section class="card shadow-sm border-0 h-100">
                <div class="card-body p-4">
                    <h2 class="h5">Document details</h2>
                    <dl class="row mt-3 mb-0">
                        <dt class="col-sm-4">Uploaded by</dt><dd class="col-sm-8">{{ $document->uploader?->Username ?? '—' }}</dd>
                        <dt class="col-sm-4">Reviewed by</dt><dd class="col-sm-8">{{ $document->approver?->Username ?? 'Not reviewed' }}</dd>
                        <dt class="col-sm-4">Uploaded</dt><dd class="col-sm-8">{{ $document->created_at->format('M j, Y g:i A') }}</dd>
                        <dt class="col-sm-4">Description</dt><dd class="col-sm-8">{{ $document->Description ?: 'No description provided.' }}</dd>
                    </dl>
                    <hr>
                    <h3 class="h6">Attachment</h3>
                    @if($document->File_Path)
                        <a href="{{ route('documents.download', $document) }}" class="btn btn-outline-primary">Download {{ basename($document->File_Path) }}</a>
                    @else
                        <p class="text-secondary mb-0">No attachment.</p>
                    @endif
                </div>
            </section>
        </div>
        <div class="col-lg-5">
            <section class="card shadow-sm border-0 h-100">
                <div class="card-body p-4">
                    <h2 class="h5">Linked tasks</h2>
                    @forelse($document->tasks as $task)
                        <div class="d-flex justify-content-between align-items-start gap-3 border-bottom py-3">
                            <a href="{{ route('tasks.show', $task) }}">{{ $task->Task_Description }}</a>
                            <x-status-badge :status="$task->Status" />
                        </div>
                    @empty
                        <p class="text-secondary mb-0">No tasks are linked to this document.</p>
                    @endforelse
                    @if(auth()->user()->isAdmin() && $document->Status === 'Pending')
                        <a href="{{ route('admin.documents.pending') }}" class="btn btn-primary mt-3">Review pending documents</a>
                    @endif
                </div>
            </section>
        </div>
    </div>
@endsection
