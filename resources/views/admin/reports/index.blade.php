@extends('layouts.app')
@section('title', 'Printable report')
@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
        <div><h1 class="h3 mb-1">Document and task report</h1><p class="text-secondary mb-0">Printable summary · Generated {{ now()->format('M j, Y H:i') }}</p></div>
        <button type="button" class="btn btn-primary no-print" onclick="window.print()">Print report</button>
    </div>
    <section class="card shadow-sm border-0 mb-4 no-print">
        <div class="card-body">
            <form method="GET" class="row g-2 align-items-end">
                <div class="col-sm-6 col-lg-2"><label class="form-label" for="from">From</label><input id="from" type="date" name="from" class="form-control" value="{{ request('from') }}"></div>
                <div class="col-sm-6 col-lg-2"><label class="form-label" for="to">To</label><input id="to" type="date" name="to" class="form-control" value="{{ request('to') }}"></div>
                <div class="col-sm-6 col-lg-3"><label class="form-label" for="Types">Document type</label><select id="Types" name="Types" class="form-select"><option value="">All types</option>@foreach(['Internal Memo (Informational)', 'Internal Memo (Actionable)', 'External Letter'] as $type)<option value="{{ $type }}" @selected(request('Types') === $type)>{{ $type }}</option>@endforeach</select></div>
                <div class="col-sm-6 col-lg-2"><label class="form-label" for="Status">Document status</label><select id="Status" name="Status" class="form-select"><option value="">All</option>@foreach(['Draft', 'Pending', 'Approved', 'Authorized', 'Rejected'] as $status)<option value="{{ $status }}" @selected(request('Status') === $status)>{{ $status }}</option>@endforeach</select></div>
                <div class="col-sm-6 col-lg-2"><label class="form-label" for="Task_Status">Task status</label><select id="Task_Status" name="Task_Status" class="form-select"><option value="">All</option>@foreach(['Assigned', 'In Progress', 'Completed', 'Verified'] as $status)<option value="{{ $status }}" @selected(request('Task_Status') === $status)>{{ $status }}</option>@endforeach</select></div>
                <div class="col-auto"><button class="btn btn-primary">Apply filters</button> <a href="{{ route('admin.reports.index') }}" class="btn btn-outline-secondary">Reset</a></div>
            </form>
        </div>
    </section>
    <section class="card shadow-sm border-0">
        <div class="card-body">
            <h2 class="h5">e-Office summary</h2>
            <p class="text-secondary">{{ $documents->total() }} document(s) · {{ now()->format('M j, Y') }}</p>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead><tr><th>Document</th><th>Type</th><th>Status</th><th>Uploaded by</th><th>Approved by</th><th>Tasks</th><th>Verified</th><th>Created</th></tr></thead>
                    <tbody>
                    @forelse($documents as $document)
                        <tr>
                            <td class="fw-semibold">{{ $document->Title }}</td>
                            <td>{{ $document->Types }}</td>
                            <td><x-status-badge :status="$document->Status" /></td>
                            <td>{{ $document->uploader?->Username ?? '—' }}</td>
                            <td>{{ $document->approver?->Username ?? '—' }}</td>
                            <td>{{ $document->tasks->count() }}</td>
                            <td>{{ $document->tasks->where('Status', 'Verified')->count() }} / {{ $document->tasks->count() }}</td>
                            <td>{{ $document->created_at->format('Y-m-d') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-secondary py-4">No documents match these filters.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-3 no-print">{{ $documents->links('pagination::bootstrap-5') }}</div>
        </div>
    </section>
@endsection
