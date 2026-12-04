@props(['status'])

@php
    $statusClass = match ($status) {
        'Draft' => 'status-draft',
        'Pending' => 'status-pending',
        'Approved' => 'status-approved',
        'Authorized' => 'status-authorized',
        'Rejected' => 'status-rejected',
        'Assigned' => 'status-assigned',
        'In Progress' => 'status-in-progress',
        'Completed' => 'status-completed',
        'Verified' => 'status-verified',
        'Active' => 'status-active',
        'Inactive' => 'status-inactive',
        default => 'status-assigned',
    };
@endphp

<span {{ $attributes->class(['badge', 'badge-status', $statusClass]) }}>{{ $status }}</span>
