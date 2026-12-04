@extends('layouts.app')
@section('title', 'Pending document review')
@section('content')
    <div class="mb-4"><h1 class="h3 mb-1">Pending document review</h1><p class="text-secondary mb-0">Approve, authorize, or reject documents submitted by users.</p></div>
    <div class="vstack gap-3">
        @forelse($documents as $document)
            <section class="card shadow-sm border-0">
                <div class="card-body p-4">
                    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
                        <div>
                            <h2 class="h5 mb-1"><a href="{{ route('documents.show', $document) }}" class="text-decoration-none">{{ $document->Title }}</a></h2>
                            <div class="small text-secondary">{{ $document->Types }} · Uploaded by {{ $document->uploader?->Username ?? 'Unknown' }} · {{ $document->created_at->format('M j, Y') }}</div>
                        </div>
                        <x-status-badge status="Pending" />
                    </div>
                    @if($document->Description)<p class="mt-3 mb-0">{{ $document->Description }}</p>@endif
                    <div class="d-flex flex-column flex-sm-row gap-2 mt-3">
                        @if($document->File_Path)
                            <a href="{{ route('documents.download', $document) }}" class="btn btn-sm btn-outline-secondary">Download attachment</a>
                        @endif
                        <button class="btn btn-sm btn-primary" type="button" data-bs-toggle="modal" data-bs-target="#review-{{ $document->getKey() }}">Review</button>
                    </div>
                </div>
            </section>
            <div class="modal fade" id="review-{{ $document->getKey() }}" tabindex="-1" aria-labelledby="review-title-{{ $document->getKey() }}" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h2 class="modal-title fs-5" id="review-title-{{ $document->getKey() }}">Review {{ $document->Title }}</h2>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                            <p class="text-secondary">Approval will set this document to <strong>{{ $document->Types === 'Internal Memo (Informational)' ? 'Approved' : 'Authorized' }}</strong>.</p>
                            <form method="POST" action="{{ route('admin.documents.review', $document) }}" id="approve-{{ $document->getKey() }}">
                                @csrf @method('PATCH')
                                <input type="hidden" name="decision" value="approve">
                            </form>
                            <form method="POST" action="{{ route('admin.documents.review', $document) }}" id="reject-{{ $document->getKey() }}">
                                @csrf @method('PATCH')
                                <input type="hidden" name="decision" value="reject">
                                <label class="form-label" for="notes-{{ $document->getKey() }}">Revision notes required to reject</label>
                                <textarea id="notes-{{ $document->getKey() }}" name="Revision_Notes" class="form-control" rows="3" maxlength="10000" required></textarea>
                            </form>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-outline-secondary me-auto" data-bs-dismiss="modal">Cancel</button>
                            <button class="btn btn-outline-danger" type="submit" form="reject-{{ $document->getKey() }}">Reject</button>
                            <button class="btn btn-primary" type="submit" form="approve-{{ $document->getKey() }}">Approve / Authorize</button>
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="card shadow-sm border-0"><div class="card-body text-center text-secondary py-5">There are no documents awaiting review.</div></div>
        @endforelse
    </div>
    <div class="mt-3">{{ $documents->links('pagination::bootstrap-5') }}</div>
@endsection
