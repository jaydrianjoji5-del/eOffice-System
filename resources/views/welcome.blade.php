<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @include('components.theme-mode-script')
    <title>{{ config('app.name', 'ICT E-Office') }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        :root{color-scheme:light;--ink:#1e293b;--muted:#64748b;--line:#e2e8f0;--bg:#f8fafc;--card:#fff;--sidebar:#1e293b;--blue:#2563eb}
        :root[data-theme="dark"]{color-scheme:dark;--ink:#f3f4f6;--muted:#a1a1aa;--line:#374151;--bg:#111827;--card:#1f2937;--sidebar:#064e3b;--blue:#10b981}
        body{min-height:100vh;display:grid;place-items:center;padding:24px;background:var(--bg);color:var(--ink)}
        .welcome-card{width:min(720px,100%);background:var(--card);border:1px solid var(--line);border-radius:12px;padding:clamp(28px,6vw,56px);box-shadow:0 .5rem 1rem rgba(15,23,42,.1)}
        .brand-mark{display:grid;place-items:center;width:50px;height:50px;border-radius:11px;background:var(--sidebar);color:#fff;font-size:23px}
        .eyebrow{font-size:11px;font-weight:700;letter-spacing:1.2px;text-transform:uppercase;color:var(--muted)}
        h1{font-size:clamp(32px,6vw,48px);font-weight:750;letter-spacing:-1.5px}
        .lead-copy{max-width:560px;color:var(--muted);line-height:1.7}
        .btn-primary{background:var(--blue);border-color:var(--blue);border-radius:8px}
        .btn-primary:hover{background:#1d4ed8;border-color:#1d4ed8}
        .theme-toggle{position:fixed;top:20px;right:20px;display:grid;width:40px;height:40px;place-items:center;border:1px solid var(--line);border-radius:50%;background:var(--card);color:var(--ink);font-size:16px}
        :root[data-theme="dark"] .btn-primary,:root[data-theme="dark"] .btn-primary:hover{background:#10b981;border-color:#10b981;color:#052e25}
    </style>
</head>
<body>
    <button class="theme-toggle" type="button" data-theme-toggle aria-label="Switch to dark mode" aria-pressed="false" title="Switch to dark mode">
        <i class="bi bi-moon-stars" data-theme-icon aria-hidden="true"></i>
    </button>
    <main class="welcome-card">
        <div class="brand-mark mb-4"><i class="bi bi-file-earmark-text"></i></div>
        <div class="eyebrow mb-2">ICT Department</div>
        <h1 class="mb-3">E-Office document management</h1>
        <p class="lead-copy mb-4">A central workspace for internal memos, external letters, document approvals, and ICT task assignments.</p>
        <a class="btn btn-primary px-4 py-2" href="{{ route('login') }}">Sign in <i class="bi bi-arrow-right ms-1"></i></a>
        <p class="small text-secondary mt-4 mb-0"><i class="bi bi-shield-check me-1"></i>Access is managed by your ICT administrator.</p>
    </main>
</body>
</html>
