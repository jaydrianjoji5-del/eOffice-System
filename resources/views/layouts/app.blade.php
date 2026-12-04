<!doctype html>
<html lang="en" data-bs-theme="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="dark light">
    <script>
        const savedTheme = localStorage.getItem('eoffice-theme');
        document.documentElement.dataset.bsTheme = savedTheme === 'light' ? 'light' : 'dark';
    </script>
    <title>@yield('title', 'e-Office') · e-Office ICT</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        :root,
        [data-bs-theme="dark"] {
            color-scheme: dark;
            --bs-body-bg: #0F1115;
            --bs-body-color: #F4F4F6;
            --canvas: #0F1115;
            --ink: #F4F4F6;
            --muted: #9CA3AF;
            --line: #262932;
            --card: #181A20;
            --soft: #22252E;
            --soft-hover: #2B2F3A;
            --table-hover: #20232B;
            --shadow-card: 0 4px 20px rgba(0, 0, 0, .12);
            --accent: #6366F1;
            --accent-hover: #5558E8;
            --accent-ink: #FFFFFF;
            --link: #C7D2FE;
            --link-hover: #E0E7FF;
            --brand-bg: #F4F4F6;
            --brand-ink: #18181B;
            --form-line: #353946;
            --focus-ring: rgba(129, 140, 248, .25);
            --danger-soft: #3A2028;
            --danger-ink: #FDA4AF;
            --success-soft: #19332D;
            --success-ink: #6EE7B7;
            --chart-text: #9CA3AF;
            --chart-grid: #292D37;
        }

        [data-bs-theme="light"] {
            color-scheme: light;
            --bs-body-bg: #F4F5F7;
            --bs-body-color: #18181B;
            --canvas: #F4F5F7;
            --ink: #18181B;
            --muted: #71717A;
            --line: #ECEEF2;
            --card: #FFFFFF;
            --soft: #F4F5F7;
            --soft-hover: #ECEEF2;
            --table-hover: #FAFAFA;
            --shadow-card: 0 4px 20px rgba(0, 0, 0, .02);
            --accent: #18181B;
            --accent-hover: #27272A;
            --accent-ink: #FFFFFF;
            --link: #27272A;
            --link-hover: #52525B;
            --brand-bg: #18181B;
            --brand-ink: #FFFFFF;
            --form-line: #E4E4E7;
            --focus-ring: rgba(24, 24, 27, .08);
            --danger-soft: #FFF1F2;
            --danger-ink: #BE123C;
            --success-soft: #ECFDF5;
            --success-ink: #047857;
            --chart-text: #71717A;
            --chart-grid: #F0F1F4;
        }

        body {
            min-height: 100vh;
            overflow-x: hidden;
            background: var(--canvas);
            color: var(--ink);
            font-family: 'Plus Jakarta Sans', Inter, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            -webkit-font-smoothing: antialiased;
        }

        a {
            color: var(--link);
            text-underline-offset: .18em;
        }

        a:hover {
            color: var(--link-hover);
        }

        .app-header {
            padding: 18px 0 10px;
        }

        .app-header-inner {
            max-width: 1480px;
            min-height: 62px;
            padding-right: 24px;
            padding-left: 24px;
        }

        .brand {
            display: inline-flex;
            flex: 0 0 auto;
            align-items: center;
            gap: 11px;
            color: var(--ink);
            text-decoration: none;
        }

        .brand:hover {
            color: var(--ink);
        }

        .brand-mark {
            display: grid;
            width: 42px;
            height: 42px;
            place-items: center;
            border-radius: 14px;
            background: var(--brand-bg);
            color: var(--brand-ink);
            font-size: 19px;
        }

        .brand-copy {
            display: grid;
            gap: 1px;
            line-height: 1.2;
        }

        .brand-copy strong {
            font-size: .96rem;
            font-weight: 800;
            letter-spacing: -.035em;
        }

        .brand-copy small {
            color: var(--muted);
            font-size: .7rem;
            font-weight: 500;
        }

        .navbar-toggler {
            border-color: var(--form-line);
            border-radius: 999px;
            padding: 8px 10px;
            color: var(--ink);
            background: var(--soft);
            min-width: 44px;
            min-height: 44px;
        }

        .navbar-toggler i {
            font-size: 1.3rem;
        }

        .navbar-collapse {
            align-items: center;
            justify-content: center;
            gap: 18px;
        }

        .nav-pill {
            display: flex;
            flex: 0 1 auto;
            flex-wrap: wrap;
            align-items: center;
            justify-content: center;
            gap: 3px;
            margin: 0 auto;
            padding: 5px;
            border: 1px solid var(--line);
            border-radius: 999px;
            background: var(--soft);
        }

        .nav-pill .nav-link {
            padding: 9px 14px;
            border-radius: 999px;
            color: var(--muted);
            font-size: .78rem;
            font-weight: 600;
            white-space: nowrap;
            transition: background-color .16s ease, color .16s ease, transform .16s ease;
        }

        .nav-pill .nav-link:hover {
            color: var(--ink);
            transform: translateY(-1px);
        }

        .nav-pill .nav-link.is-active {
            background: var(--accent);
            color: var(--accent-ink);
        }

        .profile-actions {
            display: flex;
            flex: 0 0 auto;
            align-items: center;
            justify-content: flex-end;
            gap: 10px;
        }

        .profile-pill {
            display: inline-flex;
            align-items: center;
            gap: 9px;
            padding: 6px 12px 6px 7px;
            border: 1px solid var(--line);
            border-radius: 999px;
            background: var(--card);
        }

        .profile-avatar {
            display: grid;
            width: 32px;
            height: 32px;
            place-items: center;
            border-radius: 50%;
            background: var(--soft-hover);
            color: var(--ink);
            font-size: .78rem;
            font-weight: 700;
        }

        .profile-name {
            color: var(--ink);
            font-size: .77rem;
            font-weight: 700;
        }

        .role-badge {
            padding: 4px 8px;
            border-radius: 999px;
            font-size: .67rem;
            font-weight: 700;
        }

        .role-admin {
            background: #EDE9FE;
            color: #5B21B6;
        }

        .role-staff {
            background: #DBEAFE;
            color: #1D4ED8;
        }

        .theme-toggle {
            border-color: var(--line);
            background: var(--soft);
            color: var(--ink);
        }

        .theme-toggle:hover {
            border-color: var(--line);
            background: var(--soft-hover);
            color: var(--ink);
        }

        .document-link-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            max-width: 100%;
            padding: 7px 11px;
            border: 1px solid var(--line);
            border-radius: 999px;
            background: var(--soft);
            color: var(--link);
            font-size: .75rem;
            font-weight: 650;
            text-decoration: none;
        }

        .document-link-pill:hover {
            border-color: var(--accent);
            background: var(--soft-hover);
            color: var(--link-hover);
        }

        .filter-pill-tabs {
            display: flex;
            flex-wrap: wrap;
            gap: 4px;
            padding: 5px;
            border: 1px solid var(--line);
            border-radius: 999px;
            background: var(--soft);
        }

        .filter-pill-tab {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 9px 14px;
            border-radius: 999px;
            color: var(--muted);
            font-size: .78rem;
            font-weight: 650;
            text-decoration: none;
            transition: background-color .16s ease, color .16s ease;
        }

        .filter-pill-tab:hover {
            background: var(--soft-hover);
            color: var(--ink);
        }

        .filter-pill-tab.active {
            background: var(--accent);
            color: var(--accent-ink);
        }

        .filter-count {
            min-width: 22px;
            padding: 2px 6px;
            border-radius: 999px;
            background: var(--soft-hover);
            color: var(--ink);
            font-size: .68rem;
            line-height: 1.4;
            text-align: center;
        }

        .filter-pill-tab.active .filter-count {
            background: rgba(255, 255, 255, .18);
            color: var(--accent-ink);
        }

        main.container {
            max-width: 1480px;
            padding-right: 24px;
            padding-left: 24px;
        }

        .card,
        .card.border-0,
        .card.shadow-sm,
        .panel,
        .metric-card {
            border: 1px solid var(--line) !important;
            border-radius: 24px;
            background: var(--card);
            box-shadow: var(--shadow-card) !important;
        }

        .card-body {
            padding: 24px;
        }

        .page-heading,
        .dashboard-heading {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 18px;
            margin-bottom: 24px;
        }

        .page-heading h1,
        .dashboard-heading h1 {
            margin: 0 0 5px;
            color: var(--ink);
            font-size: clamp(1.55rem, 2.4vw, 2rem);
            font-weight: 800;
            letter-spacing: -.055em;
        }

        .page-heading p,
        .dashboard-heading p {
            color: var(--muted) !important;
        }

        .eyebrow {
            color: var(--muted);
            font-size: .68rem;
            font-weight: 700;
            letter-spacing: .11em;
            text-transform: uppercase;
        }

        .text-secondary,
        .muted {
            color: var(--muted) !important;
        }

        .btn {
            border-radius: 999px;
            padding: 10px 20px;
            font-size: .82rem;
            font-weight: 650;
            transition: transform .16s ease, background-color .16s ease, box-shadow .16s ease;
        }

        .btn:hover {
            transform: translateY(-1px);
        }

        .btn-sm {
            padding: 7px 14px;
            font-size: .75rem;
        }

        .btn-primary,
        .btn-primary:focus,
        .btn-dark {
            border-color: var(--accent);
            background: var(--accent);
            color: var(--accent-ink);
        }

        .btn-primary:hover,
        .btn-dark:hover {
            border-color: var(--accent-hover);
            background: var(--accent-hover);
            color: var(--accent-ink);
            box-shadow: 0 5px 14px rgba(0, 0, 0, .18);
        }

        .btn-outline-primary,
        .btn-outline-secondary,
        .btn-light,
        .btn-outline-light {
            border: 1px solid var(--form-line);
            background: var(--soft);
            color: var(--ink);
        }

        .btn-outline-primary:hover,
        .btn-outline-secondary:hover,
        .btn-light:hover,
        .btn-outline-light:hover {
            border-color: var(--line);
            background: var(--soft-hover);
            color: var(--ink);
        }

        .btn-outline-danger {
            border-color: var(--line);
            background: var(--danger-soft);
            color: var(--danger-ink);
        }

        .btn-outline-danger:hover {
            border-color: var(--line);
            background: var(--danger-soft);
            color: var(--danger-ink);
        }

        .btn-outline-success {
            border-color: var(--line);
            background: var(--success-soft);
            color: var(--success-ink);
        }

        .btn-outline-success:hover {
            border-color: var(--line);
            background: var(--success-soft);
            color: var(--success-ink);
        }

        .form-control,
        .form-select {
            min-height: 44px;
            border: 1px solid var(--form-line);
            border-radius: 13px;
            background-color: var(--soft);
            color: var(--ink);
            font-size: .86rem;
        }

        .form-control:focus,
        .form-select:focus {
            border-color: var(--accent);
            box-shadow: 0 0 0 .2rem var(--focus-ring);
        }

        .form-control::placeholder {
            color: var(--muted);
            opacity: .8;
        }

        .form-label {
            color: var(--ink);
            font-size: .8rem;
            font-weight: 650;
        }

        .form-text {
            color: var(--muted);
        }

        .table {
            --bs-table-bg: transparent;
            --bs-table-color: var(--ink);
            --bs-table-hover-bg: var(--table-hover);
            --bs-table-hover-color: var(--ink);
            --bs-table-border-color: var(--line);
            margin-bottom: 0;
        }

        .table > :not(caption) > * > * {
            padding: .9rem .75rem;
            border-bottom-color: var(--line);
            vertical-align: middle;
        }

        .table > thead > tr > th {
            color: var(--muted);
            font-size: .7rem;
            font-weight: 700;
            letter-spacing: .075em;
            text-transform: uppercase;
            white-space: nowrap;
        }

        .table-hover > tbody > tr:hover > * {
            --bs-table-bg-state: var(--table-hover);
        }

        .badge-status {
            padding: 6px 10px;
            border-radius: 999px;
            font-size: .78rem;
            font-weight: 600;
            white-space: nowrap;
        }

        .status-pending { background: #FEF3C7; color: #92400E; }
        .status-draft { background: #E4E4E7; color: #3F3F46; }
        .status-approved { background: #D1FAE5; color: #065F46; }
        .status-authorized { background: #E0E7FF; color: #3730A3; }
        .status-rejected { background: #FFE4E6; color: #9F1239; }
        .status-assigned { background: #E4E4E7; color: #3F3F46; }
        .status-in-progress { background: #E0F2FE; color: #075985; }
        .status-completed { background: #F3E8FF; color: #6B21A8; }
        .status-verified { background: #CCFBF1; color: #115E59; }
        .status-active { background: #D1FAE5; color: #065F46; }
        .status-inactive { background: #FFE4E6; color: #9F1239; }

        .alert {
            border: 1px solid transparent;
            border-radius: 18px;
        }

        .modal-content {
            overflow: hidden;
            border: 1px solid var(--line);
            border-radius: 24px;
            background: var(--card);
            color: var(--ink);
            box-shadow: 0 16px 48px rgba(0, 0, 0, .35);
        }

        .modal-header,
        .modal-footer {
            border-color: var(--line);
        }

        .pagination {
            gap: 4px;
        }

        .page-link {
            border: 0;
            border-radius: 999px !important;
            background: transparent;
            color: var(--ink);
        }

        .page-item.active .page-link {
            background: var(--accent);
            color: var(--accent-ink);
        }

        @media (min-width: 992px) and (max-width: 1199.98px) {
            .app-header-inner { flex-wrap: nowrap; padding-right: 16px; padding-left: 16px; }
            .navbar-collapse { gap: 6px; min-width: 0; }
            .nav-pill { flex-wrap: nowrap; gap: 0; }
            .nav-pill .nav-link { padding: 9px 7px; font-size: .7rem; }
            .profile-actions { gap: 5px; }
            .profile-pill { gap: 5px; padding-right: 7px; }
            .profile-name { max-width: 70px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
            .profile-actions .btn { padding-right: 10px; padding-left: 10px; }
        }

        @media (max-width: 991.98px) {
            .app-header-inner {
                row-gap: 12px;
            }

            .navbar-collapse {
                flex-direction: column;
                align-items: stretch;
                padding: 16px 0 6px;
            }

            .nav-pill {
                width: 100%;
                justify-content: flex-start;
                border-radius: 20px;
            }

            .profile-actions {
                justify-content: flex-start;
                flex-wrap: wrap;
            }

            .btn {
                min-height: 40px;
            }

            .page-heading h1,
            .dashboard-heading h1 {
                overflow-wrap: anywhere;
            }
        }

        @media (max-width: 575.98px) {
            .app-header-inner,
            main.container {
                padding-right: 16px;
                padding-left: 16px;
            }

            .nav-pill {
                justify-content: center;
            }

            .nav-pill .nav-link {
                padding: 8px 10px;
                font-size: .72rem;
            }

            .filter-pill-tabs {
                flex-direction: column;
                border-radius: 20px;
            }

            .filter-pill-tab {
                min-height: 40px;
            }

            .card-body {
                padding: 20px;
            }
        }

        @media print {
            html[data-bs-theme] {
                color-scheme: light;
                --canvas: #FFFFFF;
                --ink: #000000;
                --muted: #444444;
                --line: #DDDDDD;
                --card: #FFFFFF;
                --soft: #FFFFFF;
                --link: #000000;
                --link-hover: #000000;
                --accent: #FFFFFF;
                --accent-ink: #000000;
            }

            .no-print,
            .kpi-row,
            nav,
            footer,
            .pagination {
                display: none !important;
            }

            body {
                background: #fff !important;
                color: #000 !important;
            }

            main.container {
                max-width: none;
                padding: 0;
            }

            .card,
            .card.border-0,
            .card.shadow-sm {
                border: 0 !important;
                background: #fff !important;
                color: #000 !important;
                box-shadow: none !important;
            }

            .table {
                --bs-table-color: #000;
                --bs-table-bg: #fff;
                --bs-table-border-color: #ddd;
            }

            .table-responsive { overflow: visible !important; }
            .badge-status { background: transparent !important; color: #000 !important; border: 1px solid #777; }
            .text-secondary { color: #333 !important; }
        }
    </style>
    @stack('styles')
</head>
<body>
    <nav class="navbar navbar-expand-lg app-header no-print">
        <div class="container app-header-inner">
            <a class="brand" href="{{ route('dashboard') }}" aria-label="e-Office dashboard">
                <span class="brand-mark" aria-hidden="true"><i class="bi bi-file-earmark-text"></i></span>
                <span class="brand-copy"><strong>e-Office</strong><small>ICT workspace</small></span>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavigation" aria-controls="mainNavigation" aria-expanded="false" aria-label="Toggle navigation">
                <i class="bi bi-list" aria-hidden="true"></i>
            </button>
            <div class="collapse navbar-collapse" id="mainNavigation">
                <div class="nav-pill">
                    <a class="nav-link @if(request()->routeIs('dashboard')) is-active @endif" href="{{ route('dashboard') }}">Dashboard</a>
                    <a class="nav-link @if(request()->routeIs('documents.*')) is-active @endif" href="{{ route('documents.index') }}">Documents</a>
                    <a class="nav-link @if(request()->routeIs('tasks.*', 'admin.tasks.*')) is-active @endif" href="{{ route('tasks.index') }}">Tasks</a>
                    @if(auth()->user()->isAdmin())
                        <a class="nav-link @if(request()->routeIs('admin.documents.*')) is-active @endif" href="{{ route('admin.documents.pending') }}">Review</a>
                        <a class="nav-link @if(request()->routeIs('admin.users.*')) is-active @endif" href="{{ route('admin.users.index') }}">Users</a>
                        <a class="nav-link @if(request()->routeIs('admin.reports.*', 'reports.*')) is-active @endif" href="{{ route('reports.index') }}">Reports</a>
                        <a class="nav-link @if(request()->routeIs('admin.activity-logs.*')) is-active @endif" href="{{ route('admin.activity-logs.index') }}">Activity logs</a>
                    @endif
                </div>
                <div class="profile-actions">
                    <div class="profile-pill">
                        <span class="profile-avatar" aria-hidden="true">{{ strtoupper(substr(auth()->user()->Username, 0, 1)) }}</span>
                        <span class="profile-name">{{ auth()->user()->Username }}</span>
                        <span class="role-badge {{ auth()->user()->isAdmin() ? 'role-admin' : 'role-staff' }}">{{ auth()->user()->Role }}</span>
                    </div>
                    <button class="btn btn-sm theme-toggle" id="themeToggle" type="button" aria-label="Switch to light mode" title="Switch to light mode">
                        <i class="bi bi-sun" aria-hidden="true"></i><span class="ms-1">Light</span>
                    </button>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="btn btn-sm btn-outline-secondary" type="submit">Log out</button>
                    </form>
                </div>
            </div>
        </div>
    </nav>

    <main class="container py-4 py-lg-5">
        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif
        @if($errors->any())
            <div class="alert alert-danger" role="alert">
                <ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif
        @yield('content')
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const themeToggle = document.getElementById('themeToggle');
        const syncThemeToggle = () => {
            const isDark = document.documentElement.dataset.bsTheme === 'dark';
            const label = isDark ? 'Light' : 'Dark';
            const description = `Switch to ${label.toLowerCase()} mode`;

            themeToggle.querySelector('i').className = `bi ${isDark ? 'bi-sun' : 'bi-moon'}`;
            themeToggle.querySelector('span').textContent = label;
            themeToggle.setAttribute('aria-label', description);
            themeToggle.setAttribute('title', description);
        };

        themeToggle.addEventListener('click', () => {
            const theme = document.documentElement.dataset.bsTheme === 'dark' ? 'light' : 'dark';
            document.documentElement.dataset.bsTheme = theme;
            localStorage.setItem('eoffice-theme', theme);
            syncThemeToggle();
            window.dispatchEvent(new CustomEvent('eoffice:themechange', { detail: { theme } }));
        });

        syncThemeToggle();
    </script>
    @stack('scripts')
</body>
</html>
