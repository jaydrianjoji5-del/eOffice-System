@extends('layouts.app')
@section('title', 'Create task')
@section('content')
    <div class="page-heading">
        <div>
            <div class="eyebrow mb-2">Tasks</div>
            <h1>Create self-assigned task</h1>
            <p class="mb-0">Choose one of your documents to link this task to.</p>
        </div>
    </div>
    <section class="card shadow-sm border-0">
        <div class="card-body p-4">
            <form method="POST" action="{{ route('tasks.store') }}">
                @csrf
                <div class="mb-3">
                    <label class="form-label" for="document_id">Select document *</label>
                    <select id="document_id" name="document_id" class="form-select" required>
                        <option value="">Select one of your documents</option>
                        @foreach($documents as $document)
                            <option value="{{ $document->getKey() }}" @selected(old('document_id') == $document->getKey())>
                                #{{ $document->getKey() }} - {{ $document->Title }} ({{ $document->Status }})
                            </option>
                        @endforeach
                    </select>
                    @if($documents->isEmpty())
                        <div class="form-text text-danger">You need to upload or be linked to a document before creating a task.</div>
                    @endif
                </div>
                <div class="mb-3">
                    <label class="form-label" for="Task_Description">Task description *</label>
                    <textarea id="Task_Description" name="Task_Description" class="form-control" rows="4" required>{{ old('Task_Description') }}</textarea>
                </div>
                <button class="btn btn-primary" type="submit" @disabled($documents->isEmpty())>Create task</button>
                <a href="{{ route('tasks.index') }}" class="btn btn-outline-secondary">Cancel</a>
            </form>
        </div>
    </section>
@endsection
