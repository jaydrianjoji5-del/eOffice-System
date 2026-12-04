@extends('layouts.app')
@section('title', 'Documents')
@section('content')
    <div class="page-heading">
        <div>
            <div class="eyebrow mb-2">Records</div>
            <h1>Documents</h1>
            <p class="mb-0">Memos and letters available to you, including drafts you author or collaborate on.</p>
        </div>
        <a href="{{ route('documents.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Upload document</a>
    </div>

    @if($pendingAccessRequests->isNotEmpty())
        <section class="card access-request-inbox mb-4">
            <div class="card-body">
                <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
                    <div>
                        <div class="eyebrow mb-1">Document permissions</div>
                        <h2 class="h5 mb-0">Incoming access requests</h2>
                    </div>
                    <span class="filter-count">{{ $pendingAccessRequests->count() }}</span>
                </div>
                <div class="access-request-list">
                    @foreach($pendingAccessRequests as $accessRequest)
                        <article class="access-request-row">
                            <div>
                                <a class="fw-semibold text-decoration-none" href="{{ route('documents.show', $accessRequest->document) }}">
                                    {{ $accessRequest->document->Title }}
                                </a>
                                <div class="small text-secondary">
                                    {{ $accessRequest->requester->Username }} · {{ $accessRequest->created_at->format('M j, Y g:i A') }}
                                </div>
                                @if($accessRequest->Reason)
                                    <div class="small mt-1">{{ $accessRequest->Reason }}</div>
                                @endif
                            </div>
                            <div class="d-flex flex-wrap gap-2">
                                @foreach(['approve' => 'Approve', 'reject' => 'Reject'] as $decision => $label)
                                    <form method="POST" action="{{ route('document-access-requests.handle', $accessRequest) }}">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="decision" value="{{ $decision }}">
                                        <button class="btn btn-sm {{ $decision === 'approve' ? 'btn-primary' : 'btn-outline-secondary' }}" type="submit">{{ $label }}</button>
                                    </form>
                                @endforeach
                            </div>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    <section class="card shadow-sm border-0">
        <div class="card-body">
            <nav class="filter-pill-tabs mb-4" aria-label="Filter documents by ownership">
                @foreach([
                    'mine' => ['label' => 'My Documents', 'count' => $documentCounts['mine']],
                    'others' => ['label' => 'Other Documents', 'count' => $documentCounts['others']],
                    'all' => ['label' => 'All Documents', 'count' => $documentCounts['all']],
                ] as $tab => $details)
                    @php
                        $tabQuery = request()->except('page');
                        $tabQuery['tab'] = $tab;
                    @endphp
                    <a class="filter-pill-tab @if($activeTab === $tab) active @endif"
                       href="{{ route('documents.index', $tabQuery) }}"
                       @if($activeTab === $tab) aria-current="page" @endif>
                        {{ $details['label'] }}
                        <span class="filter-count">{{ $details['count'] }}</span>
                    </a>
                @endforeach
            </nav>

            <form method="GET" action="{{ route('documents.index') }}" class="row g-3 align-items-end mb-4">
                <input type="hidden" name="tab" value="{{ $activeTab }}">
                <div class="col-sm-6 col-lg-4">
                    <label class="form-label" for="documentSearch">Search documents</label>
                    <input id="documentSearch" name="search" type="search" class="form-control" value="{{ $search }}" placeholder="Search title or description">
                </div>
                <div class="col-sm-6 col-lg-2">
                    <label class="form-label" for="documentId">Document ID</label>
                    <input id="documentId" name="document_id" type="number" class="form-control" min="1" step="1" value="{{ $documentId }}" placeholder="e.g. 1042">
                </div>
                <div class="col-sm-6 col-lg-2">
                    <label class="form-label" for="documentStatus">Status</label>
                    <select id="documentStatus" name="status" class="form-select">
                        <option value="">All statuses</option>
                        @foreach(['Draft', 'Pending', 'Approved', 'Authorized', 'Rejected'] as $documentStatus)
                            <option value="{{ $documentStatus }}" @selected($status === $documentStatus)>{{ $documentStatus }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-sm-6 col-lg-4 d-flex flex-column flex-sm-row gap-2">
                    <button class="btn btn-primary" type="submit">Apply</button>
                    <a class="btn btn-outline-secondary" href="{{ route('documents.index', ['tab' => $activeTab]) }}">Clear</a>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr><th>Title</th><th>Type</th><th>Uploaded by</th><th>Status</th><th>Created / updated</th><th>Attachment</th></tr>
                    </thead>
                    <tbody>
                    @forelse($documents as $document)
                        @php
                            $hasDocumentAccess = $document->hasDocumentAccess(auth()->user());
                            $hasPendingAccessRequest = ! $isAdmin && $document->accessRequests->isNotEmpty();
                        @endphp
                        <tr>
                            <td>
                                <div class="d-flex flex-wrap align-items-center gap-2">
                                    @if($hasDocumentAccess)
                                        <a class="fw-semibold text-decoration-none" href="{{ route('documents.show', $document) }}">{{ $document->Title }}</a>
                                        <span class="document-id-pill">#{{ $document->getKey() }}</span>
                                    @else
                                        <span class="fw-semibold">{{ $document->Title }}</span>
                                    @endif
                                </div>
                            </td>
                            <td>{{ $document->Types }}</td>
                            <td>{{ $document->uploader?->Username ?? '—' }}</td>
                            <td class="text-nowrap"><x-status-badge :status="$document->Status" /></td>
                            <td class="text-nowrap">
                                @if($hasDocumentAccess)
                                    <div>{{ $document->created_at->format('M j, Y') }}</div>
                                    <div class="small text-secondary">Updated {{ $document->updated_at->format('M j, Y') }}</div>
                                @endif
                            </td>
                            <td class="text-nowrap">
                                @if($hasDocumentAccess)
                                    <div class="d-flex gap-2">
                                        <a class="btn btn-sm btn-outline-secondary" href="{{ route('documents.show', $document) }}">View</a>
                                        @if($document->File_Path)
                                            <a class="btn btn-sm btn-outline-primary" href="{{ route('documents.download', $document) }}">Download</a>
                                        @endif
                                    </div>
                                @elseif($hasPendingAccessRequest)
                                    <span class="badge badge-status status-pending">Access Requested</span>
                                @else
                                    <form method="POST" action="{{ route('documents.access-requests.store', $document) }}" class="access-request-form">
                                        @csrf
                                        <input class="form-control form-control-sm mb-2" type="text" name="Reason" maxlength="255" placeholder="Reason (optional)" aria-label="Optional reason for requesting access">
                                        <button class="btn btn-sm btn-outline-secondary" type="submit">Request Access</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-secondary py-4">No documents match these filters.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-3">{{ $documents->links('pagination::bootstrap-5') }}</div>
        </div>
    </section>
@endsection

@push('styles')
    <style>
        .access-request-list {
            display: grid;
            gap: 10px;
        }

        .access-request-row {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: center;
            gap: 14px;
            padding: 14px;
            border: 1px solid var(--line);
            border-radius: 16px;
            background: var(--soft);
        }

        .access-request-form {
            min-width: 175px;
        }

        .document-id-pill {
            padding: 3px 8px;
            border: 1px solid var(--line);
            border-radius: 999px;
            background: var(--soft);
            color: var(--muted);
            font-size: .68rem;
            font-weight: 700;
            white-space: nowrap;
        }
    </style>
@endpush
