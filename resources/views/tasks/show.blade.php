@extends('layouts.app')
@section('title', 'Task details')
@section('content')
    <div class="d-flex flex-column flex-sm-row justify-content-between align-items-start gap-3 mb-4">
        <div><div class="text-secondary small">Task #{{ $task->getKey() }}</div><h1 class="h3">{{ $task->Task_Description }}</h1></div>
        <a href="{{ route('tasks.index') }}" class="btn btn-outline-secondary">Back to tasks</a>
    </div>
    <section class="card shadow-sm border-0">
        <div class="card-body p-4">
            <dl class="row mb-0">
                <dt class="col-sm-3">Assigned to</dt><dd class="col-sm-9">{{ $task->assignedUser->Username }}</dd>
                <dt class="col-sm-3">Status</dt><dd class="col-sm-9"><x-status-badge :status="$task->Status" /></dd>
                <dt class="col-sm-3">Linked document</dt><dd class="col-sm-9">{{ $task->documents->map(fn ($document) => "#{$document->getKey()} - {$document->Title}")->join(', ') ?: 'No linked document' }}</dd>
                <dt class="col-sm-3">Created</dt><dd class="col-sm-9">{{ $task->created_at->format('M j, Y g:i A') }}</dd>
            </dl>
        </div>
    </section>
@endsection
