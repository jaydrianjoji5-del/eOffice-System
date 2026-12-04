@extends('layouts.app')
@section('title', 'Assign task')
@section('content')
    <div class="mb-4"><h1 class="h3 mb-1">Assign task</h1><p class="text-secondary mb-0">Only authorized documents and active Staff accounts are eligible.</p></div>
    <section class="card shadow-sm border-0">
        <div class="card-body p-4">
            <form method="POST" action="{{ route('admin.tasks.store') }}">
                @csrf
                <div class="mb-3">
                    <label class="form-label" for="Document_ID">Authorized document *</label>
                    <select id="Document_ID" name="Document_ID" class="form-select" required>
                        <option value="">Select a document</option>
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
                <div class="mb-3">
                    <label class="form-label" for="Task_Description">Task description *</label>
                    <textarea id="Task_Description" name="Task_Description" class="form-control" rows="4" required>{{ old('Task_Description') }}</textarea>
                </div>
                <button class="btn btn-primary" @disabled($documents->isEmpty() || $staff->isEmpty())>Assign task</button>
                <a href="{{ route('tasks.index') }}" class="btn btn-outline-secondary">Cancel</a>
            </form>
        </div>
    </section>
@endsection
