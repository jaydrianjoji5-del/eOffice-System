@extends('layouts.app')
@section('title', 'Activity logs')
@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
        <div><h1 class="h3 mb-1">Activity logs</h1><p class="text-secondary mb-0">Audit trail of account, document, and task activity.</p></div>
        <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary">Back to users</a>
    </div>
    <section class="card shadow-sm border-0">
        <div class="card-body">
            <form method="GET" class="row g-2 mb-3">
                <div class="col-md-4"><input name="search" class="form-control" value="{{ request('search') }}" placeholder="Search user, action, or description"></div>
                <div class="col-md-2"><select name="Role" class="form-select"><option value="">All roles</option>@foreach(['Staff', 'Admin'] as $role)<option value="{{ $role }}" @selected(request('Role') === $role)>{{ $role }}</option>@endforeach</select></div>
                <div class="col-md-2"><input type="date" name="from" class="form-control" value="{{ request('from') }}" aria-label="From date"></div>
                <div class="col-md-2"><input type="date" name="to" class="form-control" value="{{ request('to') }}" aria-label="To date"></div>
                <div class="col-auto"><button class="btn btn-outline-secondary">Filter</button></div>
            </form>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead><tr><th>Time</th><th>User</th><th>Role</th><th>Action</th><th>Description</th></tr></thead>
                    <tbody>
                    @forelse($logs as $log)
                        <tr><td class="text-nowrap">{{ $log->created_at->format('Y-m-d H:i:s') }}</td><td>{{ $log->user->Username }}</td><td>{{ $log->user->Role }}</td><td>{{ $log->Action }}</td><td>{{ $log->Description }}</td></tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-secondary py-4">No activity matches the selected filters.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-3">{{ $logs->links('pagination::bootstrap-5') }}</div>
        </div>
    </section>
@endsection
