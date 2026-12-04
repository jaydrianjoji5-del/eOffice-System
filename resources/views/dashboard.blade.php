@extends('layouts.app')
@section('title', 'Dashboard')
@section('content')
    @php
        $documentStatusLabels = ['Draft', 'Pending', 'Approved', 'Authorized', 'Rejected'];
        $taskStatusLabels = ['Assigned', 'In Progress', 'Completed', 'Verified'];
        $documentStatusValues = array_map(fn ($status) => (int) ($documentCounts[$status] ?? 0), $documentStatusLabels);
        $taskStatusValues = array_map(fn ($status) => (int) ($taskCounts[$status] ?? 0), $taskStatusLabels);
        $isAdmin = auth()->user()->isAdmin();
    @endphp

    <div class="dashboard-heading">
        <div>
            <div class="eyebrow mb-2">Your workspace</div>
            <h1>Dashboard</h1>
            <p class="mb-0">Welcome back, {{ auth()->user()->Username }}</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a class="btn btn-primary" href="{{ route('documents.create') }}"><i class="bi bi-plus-lg me-1"></i> Upload document</a>
            @if($isAdmin)
                <a class="btn btn-outline-secondary" href="{{ route('admin.documents.pending') }}">Review pending</a>
            @endif
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-6 col-xl-3">
            <a class="text-decoration-none d-block h-100" href="{{ route('documents.index') }}">
                <section class="card h-100 dashboard-kpi">
                    <div class="card-body">
                        <div class="d-flex align-items-start justify-content-between">
                            <span class="kpi-icon kpi-green"><i class="bi bi-file-earmark-text"></i></span>
                            <span class="kpi-arrow" aria-hidden="true">↗</span>
                        </div>
                        <div class="kpi-number">{{ $totalDocumentCount }}</div>
                        <div class="kpi-label">Total Documents</div>
                    </div>
                </section>
            </a>
        </div>
        <div class="col-6 col-xl-3">
            <a class="text-decoration-none d-block h-100" href="{{ $isAdmin ? route('admin.documents.pending') : route('documents.index') }}">
                <section class="card h-100 dashboard-kpi">
                    <div class="card-body">
                        <div class="d-flex align-items-start justify-content-between">
                            <span class="kpi-icon kpi-amber"><i class="bi bi-hourglass-split"></i></span>
                            <span class="kpi-arrow" aria-hidden="true">↗</span>
                        </div>
                        <div class="kpi-number">{{ $pendingDocumentCount }}</div>
                        <div class="kpi-label">Pending Review</div>
                    </div>
                </section>
            </a>
        </div>
        <div class="col-6 col-xl-3">
            <a class="text-decoration-none d-block h-100" href="{{ route('tasks.index') }}">
                <section class="card h-100 dashboard-kpi">
                    <div class="card-body">
                        <div class="d-flex align-items-start justify-content-between">
                            <span class="kpi-icon kpi-blue"><i class="bi bi-check2-square"></i></span>
                            <span class="kpi-arrow" aria-hidden="true">↗</span>
                        </div>
                        <div class="kpi-number">{{ $activeTaskCount }}</div>
                        <div class="kpi-label">Active Tasks</div>
                    </div>
                </section>
            </a>
        </div>
        <div class="col-6 col-xl-3">
            <a class="text-decoration-none d-block h-100" href="{{ $isAdmin ? route('admin.users.index') : route('tasks.index') }}">
                <section class="card h-100 dashboard-kpi">
                    <div class="card-body">
                        <div class="d-flex align-items-start justify-content-between">
                            <span class="kpi-icon kpi-purple"><i class="bi bi-people"></i></span>
                            <span class="kpi-arrow" aria-hidden="true">↗</span>
                        </div>
                        <div class="kpi-number">{{ $isAdmin ? $activeUserCount : $totalTaskCount }}</div>
                        <div class="kpi-label">{{ $isAdmin ? 'Active Users' : 'Total Tasks' }}</div>
                    </div>
                </section>
            </a>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-lg-4">
            <section class="card h-100 chart-card">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <div>
                            <div class="eyebrow mb-1">Documents</div>
                            <h2 class="h5 mb-0">Document lifecycle</h2>
                        </div>
                        <a class="chart-link" href="{{ route('documents.index') }}" aria-label="View all documents"><i class="bi bi-arrow-up-right"></i></a>
                    </div>
                    <div class="chart-wrap chart-donut"><canvas id="documentStatusChart" aria-label="Document status breakdown chart"></canvas></div>
                    <div class="chart-legend">
                        @foreach($documentStatusLabels as $index => $status)
                            <span class="legend-item"><i class="legend-dot dot-{{ strtolower($status) }}"></i>{{ $status }} <strong>{{ $documentStatusValues[$index] }}</strong></span>
                        @endforeach
                    </div>
                </div>
            </section>
        </div>

        <div class="col-lg-4">
            <section class="card h-100 chart-card">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <div>
                            <div class="eyebrow mb-1">Tasks</div>
                            <h2 class="h5 mb-0">Task execution pipeline</h2>
                        </div>
                        <a class="chart-link" href="{{ route('tasks.index') }}" aria-label="View tasks"><i class="bi bi-arrow-up-right"></i></a>
                    </div>
                    <div class="chart-wrap chart-bar"><canvas id="taskStatusChart" aria-label="Task status counts chart"></canvas></div>
                    <div class="chart-legend">
                        @foreach($taskStatusLabels as $index => $status)
                            <span class="legend-item"><i class="legend-dot dot-task-{{ $index }}"></i>{{ $status }} <strong>{{ $taskStatusValues[$index] }}</strong></span>
                        @endforeach
                    </div>
                </div>
            </section>
        </div>

        <div class="col-lg-4">
            <section class="card h-100 chart-card">
                <div class="card-body d-flex flex-column">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <div>
                            <div class="eyebrow mb-1">At a glance</div>
                            <h2 class="h5 mb-0">System status overview</h2>
                        </div>
                        @if($isAdmin)
                            <a class="chart-link" href="{{ route('admin.reports.index') }}" aria-label="Open printable report"><i class="bi bi-arrow-up-right"></i></a>
                        @else
                            <a class="chart-link" href="{{ route('documents.index') }}" aria-label="View documents"><i class="bi bi-arrow-up-right"></i></a>
                        @endif
                    </div>
                    <p class="small text-secondary mb-2">Current document and task counts by workflow stage</p>
                    <div class="chart-wrap chart-line flex-grow-1"><canvas id="systemOverviewChart" aria-label="Current system status counts chart"></canvas></div>
                    <div class="chart-legend mt-2">
                        <span class="legend-item"><i class="legend-dot dot-overview-documents"></i>Documents</span>
                        <span class="legend-item"><i class="legend-dot dot-overview-tasks"></i>Tasks</span>
                    </div>
                    <div class="d-flex flex-wrap gap-2 mt-3">
                        @if($isAdmin)
                            <a class="btn btn-sm btn-outline-secondary" href="{{ route('admin.documents.pending') }}">Review pending</a>
                            <a class="btn btn-sm btn-outline-secondary" href="{{ route('admin.reports.index') }}">Printable report</a>
                        @else
                            <a class="btn btn-sm btn-outline-secondary" href="{{ route('documents.index') }}">Documents</a>
                            <a class="btn btn-sm btn-outline-secondary" href="{{ route('tasks.index') }}">My tasks</a>
                        @endif
                    </div>
                </div>
            </section>
        </div>
    </div>
@endsection

@push('styles')
    <style>
        .dashboard-kpi {
            transition: transform .18s ease, box-shadow .18s ease;
        }

        .dashboard-kpi:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 28px rgba(24, 24, 27, .07) !important;
        }

        .dashboard-kpi .card-body {
            padding: 22px;
        }

        .kpi-icon {
            display: grid;
            width: 44px;
            height: 44px;
            place-items: center;
            border-radius: 50%;
            font-size: 19px;
        }

        .kpi-green { background: #DCFCE7; color: #15803D; }
        .kpi-amber { background: #FEF3C7; color: #B45309; }
        .kpi-blue { background: #DBEAFE; color: #1D4ED8; }
        .kpi-purple { background: #F3E8FF; color: #7E22CE; }

        .kpi-arrow,
        .chart-link {
            display: grid;
            width: 36px;
            height: 36px;
            place-items: center;
            border-radius: 50%;
            background: var(--soft);
            color: #52525B;
            font-size: 1.15rem;
            line-height: 1;
        }

        .kpi-number {
            margin-top: 21px;
            color: var(--ink);
            font-size: 2.25rem;
            font-weight: 800;
            letter-spacing: -.06em;
            line-height: 1.1;
        }

        .kpi-label {
            margin-top: 6px;
            color: var(--muted);
            font-size: .79rem;
            font-weight: 600;
        }

        .chart-card .card-body {
            padding: 22px;
        }

        .chart-card h2 {
            font-size: 1rem;
            font-weight: 750;
            letter-spacing: -.03em;
        }

        .chart-link {
            text-decoration: none;
            font-size: .9rem;
        }

        .chart-wrap {
            position: relative;
            width: 100%;
        }

        .chart-donut { height: 188px; }
        .chart-bar { height: 220px; }
        .chart-line { min-height: 190px; }

        .chart-legend {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-top: 16px;
        }

        .legend-item {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 9px;
            border: 1px solid var(--line);
            border-radius: 999px;
            color: var(--muted);
            font-size: .67rem;
        }

        .legend-item strong {
            color: var(--ink);
            font-weight: 700;
        }

        .legend-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
        }

        .dot-pending { background: #F59E0B; }
        .dot-draft { background: #94A3B8; }
        .dot-approved { background: #10B981; }
        .dot-authorized { background: #6366F1; }
        .dot-rejected { background: #F43F5E; }
        .dot-task-0 { background: #94A3B8; }
        .dot-task-1 { background: #38BDF8; }
        .dot-task-2 { background: #A855F7; }
        .dot-task-3 { background: #14B8A6; }
        .dot-overview-documents { background: #6366F1; }
        .dot-overview-tasks { background: #14B8A6; }

        @media (max-width: 575.98px) {
            .dashboard-kpi .card-body {
                padding: 17px;
            }

            .kpi-number {
                font-size: 1.85rem;
            }
        }
    </style>
@endpush

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            if (typeof Chart === 'undefined') {
                return;
            }

            const documentLabels = @json($documentStatusLabels);
            const documentValues = @json($documentStatusValues);
            const taskLabels = @json($taskStatusLabels);
            const taskValues = @json($taskStatusValues);
            const documentColors = ['#94A3B8', '#F59E0B', '#10B981', '#6366F1', '#F43F5E'];
            const taskColors = ['#94A3B8', '#38BDF8', '#A855F7', '#14B8A6'];
            const sharedOptions = {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#18181B',
                        padding: 11,
                        titleFont: { family: 'Plus Jakarta Sans' },
                        bodyFont: { family: 'Plus Jakarta Sans' },
                        cornerRadius: 10,
                    },
                },
            };
            const charts = [];

            charts.push(new Chart(document.getElementById('documentStatusChart'), {
                type: 'doughnut',
                data: {
                    labels: documentLabels,
                    datasets: [{
                        data: documentValues,
                        backgroundColor: documentColors,
                        borderWidth: 0,
                        hoverOffset: 5,
                    }],
                },
                options: {
                    ...sharedOptions,
                    cutout: '72%',
                    plugins: {
                        ...sharedOptions.plugins,
                        tooltip: {
                            ...sharedOptions.plugins.tooltip,
                            callbacks: {
                                label: (context) => ` ${context.label}: ${context.raw}`,
                            },
                        },
                    },
                },
            }));

            charts.push(new Chart(document.getElementById('taskStatusChart'), {
                type: 'bar',
                data: {
                    labels: taskLabels,
                    datasets: [{
                        data: taskValues,
                        backgroundColor: taskColors,
                        borderRadius: 8,
                        borderSkipped: false,
                        maxBarThickness: 38,
                    }],
                },
                options: {
                    ...sharedOptions,
                    scales: {
                        x: {
                            grid: { display: false },
                            border: { display: false },
                            ticks: { color: '#71717A', font: { family: 'Plus Jakarta Sans', size: 10 } },
                        },
                        y: {
                            beginAtZero: true,
                            ticks: { precision: 0, color: '#A1A1AA', font: { family: 'Plus Jakarta Sans', size: 10 } },
                            grid: { color: '#F0F1F4', drawBorder: false },
                            border: { display: false },
                        },
                    },
                },
            }));

            const overviewCanvas = document.getElementById('systemOverviewChart');
            const context = overviewCanvas.getContext('2d');
            const areaFill = context.createLinearGradient(0, 0, 0, 210);
            areaFill.addColorStop(0, 'rgba(99, 102, 241, .20)');
            areaFill.addColorStop(1, 'rgba(99, 102, 241, 0)');

            charts.push(new Chart(overviewCanvas, {
                type: 'line',
                data: {
                    labels: [
                        'Doc: Draft',
                        'Doc: Pending',
                        'Doc: Approved',
                        'Doc: Authorized',
                        'Doc: Rejected',
                        'Task: Assigned',
                        'Task: In Progress',
                        'Task: Completed',
                        'Task: Verified',
                    ],
                    datasets: [
                        {
                            label: 'Documents',
                            data: [...documentValues, null, null, null, null],
                            borderColor: '#6366F1',
                            backgroundColor: areaFill,
                            fill: true,
                            tension: .4,
                            pointRadius: 3,
                            pointHoverRadius: 5,
                            pointBackgroundColor: '#6366F1',
                        },
                        {
                            label: 'Tasks',
                            data: [null, null, null, null, null, ...taskValues],
                            borderColor: '#14B8A6',
                            backgroundColor: 'transparent',
                            fill: false,
                            tension: .4,
                            pointRadius: 3,
                            pointHoverRadius: 5,
                            pointBackgroundColor: '#14B8A6',
                        },
                    ],
                },
                options: {
                    ...sharedOptions,
                    scales: {
                        x: {
                            grid: { display: false },
                            border: { display: false },
                            ticks: { color: '#71717A', font: { family: 'Plus Jakarta Sans', size: 10 } },
                        },
                        y: {
                            beginAtZero: true,
                            ticks: { precision: 0, color: '#A1A1AA', font: { family: 'Plus Jakarta Sans', size: 10 } },
                            grid: { color: '#F0F1F4', drawBorder: false },
                            border: { display: false },
                        },
                    },
                },
            }));

            const applyChartTheme = () => {
                const theme = document.documentElement.dataset.bsTheme;
                const styles = getComputedStyle(document.documentElement);
                const textColor = styles.getPropertyValue('--chart-text').trim();
                const gridColor = styles.getPropertyValue('--chart-grid').trim();
                const tooltipBackground = theme === 'dark' ? '#181A20' : '#18181B';

                charts.forEach((chart) => {
                    chart.options.plugins.tooltip.backgroundColor = tooltipBackground;
                    chart.options.plugins.tooltip.titleColor = textColor;
                    chart.options.plugins.tooltip.bodyColor = textColor;

                    Object.values(chart.options.scales ?? {}).forEach((scale) => {
                        if (scale.ticks) {
                            scale.ticks.color = textColor;
                        }
                        if (scale.grid) {
                            scale.grid.color = gridColor;
                        }
                        if (scale.border) {
                            scale.border.color = gridColor;
                        }
                    });

                    chart.update('none');
                });
            };

            window.addEventListener('eoffice:themechange', applyChartTheme);
            applyChartTheme();
        });
    </script>
@endpush
