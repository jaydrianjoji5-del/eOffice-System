@extends('layouts.app')
@section('title', 'Dashboard')
@section('content')
    @php
        $isAdmin = auth()->user()->isAdmin();
        $kpis = $isAdmin ? [
            ['Total Documents', $totalDocumentCount, 'bi-file-earmark-text', route('documents.index')],
            ['Pending Review', $pendingDocumentCount, 'bi-hourglass-split', route('admin.documents.pending')],
            ['Active Tasks', $activeTaskCount, 'bi-check2-square', route('tasks.index')],
            ['Active Users', $activeUserCount, 'bi-people', route('admin.users.index')],
        ] : [
            ['My Drafts & Pending', $draftPendingCount, 'bi-file-earmark-text', route('documents.index', ['tab' => 'mine'])],
            ['My Approved / Authorized', $approvedAuthorizedCount, 'bi-check-circle', route('documents.index', ['tab' => 'mine'])],
            ['My Active Tasks', $activeTaskCount, 'bi-check2-square', route('tasks.index')],
            ['Shared With Me', $sharedDocumentCount, 'bi-people', route('documents.index', ['tab' => 'others'])],
        ];
    @endphp

    <div class="dashboard-heading">
        <div>
            <div class="eyebrow mb-2">{{ $isAdmin ? 'Department action queue' : 'Personal workspace' }}</div>
            <h1>Dashboard</h1>
            <p class="mb-0">Welcome back, {{ auth()->user()->Username }}</p>
        </div>
        <a class="btn btn-primary" href="{{ route('documents.create') }}"><i class="bi bi-plus-lg me-1"></i>Upload document</a>
    </div>

    <div class="row g-3 mb-4 kpi-row">
        @foreach($kpis as [$label, $count, $icon, $url])
            <div class="col-6 col-md-6 col-lg-3">
                <a class="text-decoration-none d-block h-100" href="{{ $url }}">
                    <section class="card h-100 dashboard-kpi">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start">
                                <span class="dashboard-icon dashboard-icon-{{ $loop->iteration }}"><i class="bi {{ $icon }}" aria-hidden="true"></i></span>
                                <span class="dashboard-quick-link" aria-hidden="true">↗</span>
                            </div>
                            <div class="dashboard-number">{{ $count }}</div>
                            <div class="dashboard-kpi-label">{{ $label }}</div>
                        </div>
                    </section>
                </a>
            </div>
        @endforeach
    </div>

    <div class="row g-3">
        @if($isAdmin)
            <div class="col-lg-7">
                <div class="dashboard-stack">
                    <section class="card"><div class="card-body">
                        <div class="dashboard-card-header">
                            <div><div class="eyebrow mb-1">Review queue</div><h2 class="h5 mb-0">Needs Admin Review</h2></div>
                            <span class="dashboard-count">{{ $pendingDocuments->count() }} Pending</span>
                        </div>
                        <div class="dashboard-list">
                            @forelse($pendingDocuments as $document)
                                <div class="dashboard-row">
                                    <span class="dashboard-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($document->uploader?->Username ?: 'Unknown', 0, 1)) }}</span>
                                    <div class="dashboard-row-content">
                                        <a class="dashboard-row-title" href="{{ route('documents.show', $document) }}">{{ $document->Title }}</a>
                                        <div class="dashboard-row-meta"><span>#{{ $document->getKey() }}</span><span>{{ $document->uploader?->Username ?? 'Unknown' }}</span><span class="dashboard-type-pill">{{ $document->Types }}</span></div>
                                    </div>
                                    <a class="btn btn-sm dashboard-review-button" href="{{ route('documents.show', $document) }}" aria-label="Review {{ $document->Title }}">Review</a>
                                </div>
                            @empty
                                <p class="text-secondary mb-0">No documents need review.</p>
                            @endforelse
                        </div>
                        <a class="btn btn-sm btn-outline-secondary mt-3" href="{{ route('admin.documents.pending') }}">All pending documents</a>
                    </div></section>

                    <section class="card"><div class="card-body">
                        <div class="dashboard-card-header">
                            <div><div class="eyebrow mb-1">Document permissions</div><h2 class="h5 mb-0">Pending Access Requests</h2></div>
                        </div>
                        @if($pendingAccessRequests === null)
                            <p class="text-secondary mb-0">Access requests are unavailable. Recently submitted documents needing attention are shown in the review queue.</p>
                        @else
                            <div class="dashboard-list">
                                @forelse($pendingAccessRequests as $accessRequest)
                                    <div class="dashboard-row">
                                        <div class="dashboard-row-content">
                                            <a class="dashboard-row-title" href="{{ route('documents.show', $accessRequest->document) }}">{{ $accessRequest->document->Title }}</a>
                                            <div class="dashboard-row-meta"><span>#{{ $accessRequest->Document_ID }}</span><span>{{ $accessRequest->requester?->Username ?? 'Unknown' }}</span><span>{{ $accessRequest->created_at->format('M j, Y H:i') }}</span></div>
                                            @if($accessRequest->Reason)<p class="small mt-2 mb-0">{{ $accessRequest->Reason }}</p>@endif
                                        </div>
                                        <div class="dashboard-row-actions">
                                            <form method="POST" action="{{ route('document-access-requests.handle', $accessRequest) }}">@csrf @method('PATCH')<input type="hidden" name="decision" value="approve"><button class="btn btn-sm btn-outline-success">Approve</button></form>
                                            <form method="POST" action="{{ route('document-access-requests.handle', $accessRequest) }}">@csrf @method('PATCH')<input type="hidden" name="decision" value="reject"><button class="btn btn-sm btn-outline-danger">Reject</button></form>
                                        </div>
                                    </div>
                                @empty
                                    <div class="dashboard-empty"><i class="bi bi-check2-circle" aria-hidden="true"></i><span>All caught up — no pending access requests.</span></div>
                                @endforelse
                            </div>
                            <a class="btn btn-sm btn-outline-secondary mt-3" href="{{ route('documents.index') }}">All access requests</a>
                        @endif
                    </div></section>
                </div>
            </div>
            <div class="col-lg-5">
                <section class="card h-100"><div class="card-body">
                    <div class="dashboard-card-header">
                        <div><div class="eyebrow mb-1">Department activity</div><h2 class="h5 mb-0">Recent Activity Logs</h2></div>
                    </div>
                    <div class="dashboard-timeline">
                        @forelse($recentActivity as $activity)
                            @php
                                $action = strtolower($activity->Action);
                                $indicator = str_contains($action, 'login') ? 'login' : (str_contains($action, 'document') ? 'document' : (str_contains($action, 'task') ? 'task' : 'other'));
                            @endphp
                            <div class="dashboard-timeline-item">
                                <span class="dashboard-timeline-dot dashboard-timeline-{{ $indicator }}" aria-hidden="true"></span>
                                <div class="dashboard-timeline-content">
                                    <div class="dashboard-activity-title">{{ $activity->Action }}</div>
                                    <div class="dashboard-activity-description">{{ $activity->Description }}</div>
                                    <div class="dashboard-activity-footer"><span class="dashboard-user-pill">{{ $activity->user?->Username ?? 'Unknown' }}</span><time datetime="{{ $activity->created_at->toIso8601String() }}">{{ $activity->created_at->format('M j, Y H:i') }}</time></div>
                                </div>
                            </div>
                        @empty
                            <p class="text-secondary mb-0">No recent activity.</p>
                        @endforelse
                    </div>
                    <a class="btn btn-sm btn-outline-secondary mt-3" href="{{ route('admin.activity-logs.index') }}">All activity</a>
                </div></section>
            </div>
        @else
            <div class="col-lg-7">
                <div class="dashboard-stack">
                    <section class="card"><div class="card-body">
                        <div class="dashboard-card-header">
                            <div><div class="eyebrow mb-1">Pick up where you left off</div><h2 class="h5 mb-0">My Active Drafts</h2></div>
                        </div>
                        <div class="dashboard-list">
                            @forelse($drafts as $document)
                                <div class="dashboard-row dashboard-draft">
                                    <div class="dashboard-row-content">
                                        <a class="dashboard-row-title" href="{{ route('documents.draft', $document) }}">{{ $document->Title }}</a>
                                        <div class="dashboard-row-meta"><span>#{{ $document->getKey() }}</span><x-status-badge :status="$document->Status" /></div>
                                    </div>
                                    <a class="btn btn-sm btn-outline-secondary" href="{{ route('documents.draft', $document) }}" aria-label="Open draft {{ $document->Title }}">Open Draft <span aria-hidden="true">→</span></a>
                                </div>
                            @empty
                                <p class="text-secondary mb-0">No drafts need your attention.</p>
                            @endforelse
                        </div>
                    </div></section>

                    <section class="card"><div class="card-body">
                        <div class="dashboard-card-header">
                            <div><div class="eyebrow mb-1">Your next steps</div><h2 class="h5 mb-0">My To-Do Tasks</h2></div>
                        </div>
                        <div class="dashboard-list">
                            @forelse($activeTasks as $task)
                                <div class="dashboard-row">
                                    <div class="dashboard-row-content">
                                        <a class="dashboard-row-title" href="{{ route('tasks.show', $task) }}">{{ $task->Task_Description }}</a>
                                        <div class="dashboard-row-meta">
                                            @foreach($task->documents as $document)
                                                <a class="document-link-pill" href="{{ route('documents.show', $document) }}">#{{ $document->getKey() }} - {{ $document->Title }}</a>
                                            @endforeach
                                            <x-status-badge :status="$task->Status" />
                                        </div>
                                    </div>
                                    <form method="POST" action="{{ route('tasks.status', $task) }}">@csrf @method('PATCH')<input type="hidden" name="Status" value="{{ $task->Status === 'Assigned' ? 'In Progress' : 'Completed' }}"><button class="btn btn-sm btn-outline-primary" aria-label="{{ $task->Status === 'Assigned' ? 'Start' : 'Complete' }} {{ $task->Task_Description }}">{{ $task->Status === 'Assigned' ? 'Start' : 'Complete' }}</button></form>
                                </div>
                            @empty
                                <p class="text-secondary mb-0">No active tasks assigned to you.</p>
                            @endforelse
                        </div>
                    </div></section>
                </div>
            </div>
            <div class="col-lg-5">
                <section class="card h-100"><div class="card-body">
                    <div class="dashboard-card-header">
                        <div><div class="eyebrow mb-1">Your workflow</div><h2 class="h5 mb-0">My Task Progress</h2></div>
                    </div>
                    @php
                        $taskLabels = ['Assigned', 'In Progress', 'Completed', 'Verified'];
                        $taskValues = array_map(fn ($status) => (int) ($taskCounts[$status] ?? 0), $taskLabels);
                    @endphp
                    <div class="dashboard-chart">
                        <canvas id="personalTaskChart" role="img" aria-label="My task progress by status"></canvas>
                        <div class="dashboard-chart-center" aria-hidden="true"><strong>{{ array_sum($taskValues) }}</strong><span>Total tasks</span></div>
                    </div>
                    <div class="dashboard-legend">
                        @foreach($taskLabels as $index => $label)
                            <span class="dashboard-legend-item"><i class="dashboard-legend-dot dashboard-legend-{{ $index }}" aria-hidden="true"></i><span>{{ $label }}</span><strong>{{ $taskValues[$index] }}</strong></span>
                        @endforeach
                    </div>
                    <p class="dashboard-chart-total">Total tasks: {{ array_sum($taskValues) }}</p>
                </div></section>
            </div>
        @endif
    </div>
@endsection

@push('styles')
    <style>
        .dashboard-kpi { transition: transform .18s ease, border-color .18s ease; }
        .dashboard-kpi:hover { transform: translateY(-2px); border-color: #363A47 !important; }
        .dashboard-kpi .card-body { padding: 22px; }
        .dashboard-icon { display: grid; width: 44px; height: 44px; place-items: center; border-radius: 50%; font-size: 19px; }
        .dashboard-icon-1 { background: rgba(16, 185, 129, .14); color: #34D399; }
        .dashboard-icon-2 { background: rgba(245, 158, 11, .14); color: #FBBF24; }
        .dashboard-icon-3 { background: rgba(99, 102, 241, .14); color: #818CF8; }
        .dashboard-icon-4 { background: rgba(236, 72, 153, .14); color: #F472B6; }
        .dashboard-quick-link { display: grid; width: 34px; height: 34px; place-items: center; border-radius: 50%; background: #22252E; color: #9CA3AF; font-size: 1.1rem; }
        .dashboard-number { margin-top: 20px; color: var(--ink); font-size: clamp(1.5rem, 4vw, 2.25rem); font-weight: 800; letter-spacing: -.05em; line-height: 1.1; }
        .dashboard-kpi-label { margin-top: 6px; color: var(--muted); font-size: .79rem; font-weight: 600; }
        .dashboard-stack { display: grid; gap: 1rem; }
        .dashboard-card-header { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; margin-bottom: 20px; }
        .dashboard-card-header h2 { color: var(--ink); font-weight: 750; letter-spacing: -.03em; }
        .dashboard-count { padding: 6px 10px; border-radius: 999px; background: rgba(245, 158, 11, .14); color: #FBBF24; font-size: .72rem; font-weight: 700; }
        .dashboard-list { display: grid; gap: 10px; }
        .dashboard-row { display: flex; flex-wrap: wrap; align-items: center; gap: 12px; padding: 14px 16px; border-radius: 16px; background: #1E2028; }
        .dashboard-row-content { flex: 1 1 180px; min-width: 0; }
        .dashboard-row-title { color: var(--ink); font-size: .86rem; font-weight: 700; text-decoration: none; overflow-wrap: anywhere; }
        .dashboard-row-title:hover { color: var(--link-hover); }
        .dashboard-row-meta { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; margin-top: 7px; color: var(--muted); font-size: .73rem; }
        .dashboard-row-meta .document-link-pill { overflow-wrap: anywhere; }
        .dashboard-row-actions { display: flex; flex-wrap: wrap; gap: 8px; margin-left: auto; }
        .dashboard-row > .btn, .dashboard-row > form { margin-left: auto; }
        .dashboard-type-pill, .dashboard-user-pill { display: inline-flex; padding: 5px 9px; border-radius: 999px; background: var(--soft); color: var(--muted); font-size: .68rem; font-weight: 650; }
        .dashboard-avatar { display: grid; flex: 0 0 38px; width: 38px; height: 38px; place-items: center; border-radius: 50%; background: rgba(99, 102, 241, .16); color: #A5B4FC; font-weight: 700; }
        .dashboard-review-button, .dashboard-review-button:hover { border-color: #6366F1; background: #6366F1; color: #fff; }
        .dashboard-review-button:hover { background: #5558E8; }
        .dashboard-draft .status-draft { background: rgba(245, 158, 11, .14); color: #FBBF24; }
        .dashboard-empty { display: grid; justify-items: center; gap: 8px; padding: 18px 8px; color: var(--muted); font-size: .8rem; text-align: center; }
        .dashboard-empty i { color: #34D399; font-size: 1.5rem; }
        .dashboard-timeline { display: grid; gap: 0; }
        .dashboard-timeline-item { display: flex; gap: 14px; padding: 0 0 20px; }
        .dashboard-timeline-item:last-child { padding-bottom: 0; }
        .dashboard-timeline-dot { flex: 0 0 10px; width: 10px; height: 10px; margin-top: 6px; border-radius: 50%; background: #9CA3AF; box-shadow: 0 0 0 4px rgba(156, 163, 175, .1); }
        .dashboard-timeline-login { background: #34D399; box-shadow: 0 0 0 4px rgba(16, 185, 129, .14); }
        .dashboard-timeline-document { background: #818CF8; box-shadow: 0 0 0 4px rgba(99, 102, 241, .14); }
        .dashboard-timeline-task { background: #FBBF24; box-shadow: 0 0 0 4px rgba(245, 158, 11, .14); }
        .dashboard-timeline-content { flex: 1; min-width: 0; }
        .dashboard-activity-title { color: var(--ink); font-size: .84rem; font-weight: 700; overflow-wrap: anywhere; }
        .dashboard-activity-description { margin-top: 4px; color: var(--muted); font-size: .76rem; overflow-wrap: anywhere; }
        .dashboard-activity-footer { display: flex; align-items: center; justify-content: space-between; gap: 8px; margin-top: 9px; color: var(--muted); font-size: .7rem; }
        .dashboard-activity-footer time { text-align: right; white-space: nowrap; }
        .dashboard-chart { position: relative; width: 100%; height: 250px; max-height: 260px; }
        .dashboard-chart-center { position: absolute; inset: 0; display: grid; align-content: center; justify-items: center; pointer-events: none; }
        .dashboard-chart-center strong { color: var(--ink); font-size: 2rem; line-height: 1.1; }
        .dashboard-chart-center span { color: var(--muted); font-size: .73rem; }
        .dashboard-chart-total { position: absolute; width: 1px; height: 1px; padding: 0; margin: -1px; overflow: hidden; clip: rect(0, 0, 0, 0); white-space: nowrap; border: 0; }
        .dashboard-legend { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 8px; margin-top: 20px; }
        .dashboard-legend-item { display: flex; align-items: center; gap: 8px; min-width: 0; padding: 10px; border: 1px solid var(--line); border-radius: 999px; color: var(--muted); font-size: .72rem; }
        .dashboard-legend-item strong { margin-left: auto; color: var(--ink); }
        .dashboard-legend-dot { flex: 0 0 8px; width: 8px; height: 8px; border-radius: 50%; }
        .dashboard-legend-0 { background: #94A3B8; }
        .dashboard-legend-1 { background: #38BDF8; }
        .dashboard-legend-2 { background: #A855F7; }
        .dashboard-legend-3 { background: #14B8A6; }
        [data-bs-theme="light"] .dashboard-row { background: #F4F5F7; }
        [data-bs-theme="light"] .dashboard-quick-link { background: #F4F5F7; color: #52525B; }
        [data-bs-theme="light"] .dashboard-icon-1 { color: #047857; }
        [data-bs-theme="light"] .dashboard-icon-2 { color: #B45309; }
        [data-bs-theme="light"] .dashboard-icon-3 { color: #4338CA; }
        [data-bs-theme="light"] .dashboard-icon-4 { color: #BE185D; }
        [data-bs-theme="light"] .dashboard-count, [data-bs-theme="light"] .dashboard-draft .status-draft { color: #92400E; }
        [data-bs-theme="light"] .dashboard-avatar { color: #4338CA; }
        @media (max-width: 575.98px) {
            .dashboard-kpi .card-body { padding: 16px; }
            .dashboard-row { padding: 12px; }
        }
    </style>
@endpush

@if(! $isAdmin)
    @push('scripts')
        <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                if (typeof Chart === 'undefined') {
                    document.getElementById('personalTaskChart').replaceWith('Chart unavailable. Counts are listed below.');
                    document.querySelector('.dashboard-chart-center').style.display = 'none';
                    return;
                }
                new Chart(document.getElementById('personalTaskChart'), {
                    type: 'doughnut',
                    data: { labels: @json($taskLabels), datasets: [{ data: @json($taskValues), backgroundColor: ['#94A3B8', '#38BDF8', '#A855F7', '#14B8A6'], borderWidth: 0 }] },
                    options: { responsive: true, maintainAspectRatio: false, cutout: '72%', plugins: { legend: { display: false } } },
                });
            });
        </script>
    @endpush
@endif
