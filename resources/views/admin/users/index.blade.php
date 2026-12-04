@extends('layouts.app')
@section('title', 'Users & Logs')
@section('section', 'Users')
@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4"><div><h1 class="h3 mb-1">Users</h1><p class="text-secondary mb-0">Manage Admin and Staff accounts, roles, and active status.</p></div><div class="d-flex flex-column flex-sm-row gap-2"><a href="{{ route('admin.activity-logs.index') }}" class="btn btn-outline-secondary">Activity logs</a><a href="{{ route('admin.users.create') }}" class="btn btn-primary">Add user</a></div></div>
    <section class="card shadow-sm border-0"><div class="card-body">
        <form method="GET" class="row g-2 mb-3">
            <div class="col-md-5"><input name="search" class="form-control" value="{{ request('search') }}" placeholder="Search username or email"></div>
            <div class="col-md-3"><select name="Role" class="form-select"><option value="">All roles</option>@foreach(['Staff', 'Admin'] as $role)<option @selected(request('Role') === $role)>{{ $role }}</option>@endforeach</select></div>
            <div class="col-md-3"><select name="Status" class="form-select"><option value="">All statuses</option>@foreach(['Active', 'Inactive'] as $status)<option @selected(request('Status') === $status)>{{ $status }}</option>@endforeach</select></div>
            <div class="col-auto"><button class="btn btn-light border">Filter</button></div>
        </form>
        <div class="table-responsive"><table class="table align-middle mb-0"><thead><tr><th>Username</th><th>Email</th><th>Role</th><th>Status</th><th>Created</th><th>Actions</th></tr></thead><tbody>
            @forelse($users as $user)
                <tr>
                    <td class="fw-semibold">{{ $user->Username }} @if($user->getKey() === auth()->id())<span class="text-secondary fw-normal">(you)</span>@endif</td>
                    <td>{{ $user->Email }}</td>
                    <td>{{ $user->Role }}</td>
                    <td><x-status-badge :status="$user->Status" /></td>
                    <td>{{ $user->created_at->format('M j, Y') }}</td>
                    <td class="text-nowrap">
                        @if($user->isStaff())
                            <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#manageAccessModal-{{ $user->getKey() }}">Manage Access</button>
                        @endif
                        <a href="{{ route('admin.users.edit', $user) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                    </td>
                </tr>
            @empty<tr><td colspan="6" class="text-center text-secondary py-4">No accounts found.</td></tr>@endforelse
        </tbody></table></div>
        <div class="mt-3">{{ $users->links('pagination::bootstrap-5') }}</div>

        @foreach($users as $user)
            @if($user->isStaff())
                <div class="modal fade" id="manageAccessModal-{{ $user->getKey() }}" tabindex="-1" aria-labelledby="manageAccessModalLabel-{{ $user->getKey() }}" aria-hidden="true">
                    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
                        <div class="modal-content">
                            <form method="POST" action="{{ route('admin.users.documents.update', $user) }}">
                                @csrf
                                @method('PUT')
                                <div class="modal-header">
                                    <div>
                                        <h2 class="modal-title fs-5" id="manageAccessModalLabel-{{ $user->getKey() }}">Manage document access</h2>
                                        <div class="small text-secondary">{{ $user->Username }}</div>
                                    </div>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                </div>
                                <div class="modal-body">
                                    <p class="small text-secondary">Choose documents for Viewer access. Existing Author, Collaborator, and Assignee roles are preserved.</p>
                                    <div class="manage-access-list">
                                        @forelse($documents as $accessDocument)
                                            @php
                                                $membership = $user->documents->firstWhere('Document_ID', $accessDocument->getKey());
                                                $accessRole = $membership?->pivot?->access_role;
                                                $protectedRole = in_array($accessRole, ['Author', 'Collaborator', 'Assignee'], true);
                                                $checkboxId = 'documentAccess-'.$user->getKey().'-'.$accessDocument->getKey();
                                            @endphp
                                            <label class="manage-access-option" for="{{ $checkboxId }}">
                                                <input
                                                    id="{{ $checkboxId }}"
                                                    class="form-check-input"
                                                    type="checkbox"
                                                    name="documents[]"
                                                    value="{{ $accessDocument->getKey() }}"
                                                    @checked($membership !== null)
                                                    @disabled($protectedRole)
                                                >
                                                <span class="manage-access-copy">
                                                    <span class="fw-semibold">{{ $accessDocument->Title }} <span class="text-secondary small">#{{ $accessDocument->getKey() }}</span></span>
                                                    <span class="small text-secondary">{{ $accessDocument->Types }} · {{ $accessDocument->Status }}</span>
                                                </span>
                                                @if($accessRole)
                                                    <span class="team-role">{{ $accessRole }}</span>
                                                @endif
                                            </label>
                                        @empty
                                            <p class="text-secondary mb-0">No documents are available.</p>
                                        @endforelse
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                                    <button type="submit" class="btn btn-primary">Save access</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            @endif
        @endforeach
    </div></section>
@endsection

@push('styles')
    <style>
        .manage-access-list {
            display: grid;
            gap: 8px;
        }

        .manage-access-option {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px;
            border: 1px solid var(--line);
            border-radius: 14px;
            background: var(--soft);
            cursor: pointer;
        }

        .manage-access-copy {
            display: grid;
            flex: 1;
            gap: 3px;
        }
    </style>
@endpush
