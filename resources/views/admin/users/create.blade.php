@extends('layouts.app')
@section('title', 'Add user')
@section('section', 'Users')
@section('content')
    <div class="mb-4"><h1 class="h3 mb-1">Add user</h1><p class="text-secondary mb-0">Create a Staff or Admin account.</p></div>
    <section class="card shadow-sm border-0"><div class="card-body p-4"><form method="POST" action="{{ route('admin.users.store') }}">@csrf
        <div class="row g-3">
            <div class="col-md-6"><label class="form-label" for="Username">Username *</label><input id="Username" name="Username" class="form-control" value="{{ old('Username') }}" required></div>
            <div class="col-md-6"><label class="form-label" for="Email">Email *</label><input id="Email" name="Email" type="email" class="form-control" value="{{ old('Email') }}" required></div>
            <div class="col-md-6"><label class="form-label" for="Role">Role *</label><select id="Role" name="Role" class="form-select" required>@foreach(['Staff', 'Admin'] as $role)<option value="{{ $role }}" @selected(old('Role', 'Staff') === $role)>{{ $role }}</option>@endforeach</select></div>
            <div class="col-md-6"><label class="form-label" for="Status">Status *</label><select id="Status" name="Status" class="form-select">@foreach(['Active', 'Inactive'] as $status)<option value="{{ $status }}" @selected(old('Status', 'Active') === $status)>{{ $status }}</option>@endforeach</select></div>
            <div class="col-md-6"><label class="form-label" for="Password">Password *</label><input id="Password" name="Password" type="password" class="form-control" minlength="8" required></div>
            <div class="col-md-6"><label class="form-label" for="Password_confirmation">Confirm password *</label><input id="Password_confirmation" name="Password_confirmation" type="password" class="form-control" required></div>
            <div class="col-12"><button class="btn btn-primary">Create account</button> <a href="{{ route('admin.users.index') }}" class="btn btn-light border">Cancel</a></div>
        </div>
    </form></div></section>
@endsection
