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
    <title>Sign in · e-Office ICT</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        :root,
        [data-bs-theme="dark"] {
            color-scheme: dark;
            --canvas: #0F1115;
            --ink: #F4F4F6;
            --muted: #9CA3AF;
            --line: #262932;
            --card: #181A20;
            --soft: #22252E;
            --form-line: #353946;
            --accent: #6366F1;
            --accent-hover: #5558E8;
            --accent-ink: #FFFFFF;
            --focus-ring: rgba(129, 140, 248, .25);
        }

        [data-bs-theme="light"] {
            color-scheme: light;
            --canvas: #F4F5F7;
            --ink: #18181B;
            --muted: #71717A;
            --line: #ECEEF2;
            --card: #FFFFFF;
            --soft: #F4F5F7;
            --form-line: #E4E4E7;
            --accent: #18181B;
            --accent-hover: #27272A;
            --accent-ink: #FFFFFF;
            --focus-ring: rgba(24, 24, 27, .08);
        }

        body {
            min-height: 100vh;
            overflow-x: hidden;
            background: var(--canvas);
            color: var(--ink);
            font-family: 'Plus Jakarta Sans', Inter, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            -webkit-font-smoothing: antialiased;
        }

        .login-card {
            max-width: 440px;
            border: 1px solid var(--line);
            border-radius: 24px;
            background: var(--card);
            box-shadow: 0 4px 20px rgba(0, 0, 0, .12);
        }

        .brand-mark {
            display: grid;
            width: 48px;
            height: 48px;
            place-items: center;
            border-radius: 16px;
            background: var(--accent);
            color: var(--accent-ink);
            font-size: 21px;
        }

        .form-label {
            color: var(--ink);
            font-size: .8rem;
            font-weight: 650;
        }

        .form-control {
            min-height: 48px;
            padding: 11px 17px;
            border: 1px solid var(--form-line);
            border-radius: 999px;
            background: var(--soft);
            color: var(--ink);
            font-size: .88rem;
        }

        .form-control:focus {
            border-color: var(--accent);
            box-shadow: 0 0 0 .2rem var(--focus-ring);
        }

        .form-control::placeholder {
            color: var(--muted);
            opacity: .8;
        }

        .btn-primary {
            min-height: 48px;
            border: 0;
            border-radius: 999px;
            background: var(--accent);
            color: var(--accent-ink);
            font-size: .86rem;
            font-weight: 700;
            transition: transform .16s ease, background-color .16s ease;
        }

        .btn-primary:hover {
            transform: translateY(-1px);
            background: var(--accent-hover);
            color: var(--accent-ink);
        }
    </style>
</head>
<body>
    <main class="container min-vh-100 d-flex align-items-center justify-content-center py-4">
        <section class="login-card w-100">
            <div class="p-4 p-md-5">
                <div class="brand-mark mb-4" aria-hidden="true"><i class="bi bi-file-earmark-text"></i></div>
                <div class="text-uppercase text-secondary fw-semibold mb-2" style="font-size: .7rem; letter-spacing: .12em;">e-Office ICT</div>
                <h1 class="h3 fw-bold mb-2" style="letter-spacing: -.05em;">Welcome back</h1>
                <p class="text-secondary mb-4">Sign in to manage memos and letters.</p>
                @if($errors->any())
                    <div class="alert alert-danger rounded-4" role="alert">{{ $errors->first() }}</div>
                @endif
                <form method="POST" action="{{ route('login.store') }}">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label" for="Email">Email address</label>
                        <input id="Email" class="form-control" name="Email" type="email" value="{{ old('Email') }}" autocomplete="username" placeholder="you@example.com" required autofocus>
                    </div>
                    <div class="mb-4">
                        <label class="form-label" for="Password">Password</label>
                        <input id="Password" class="form-control" name="Password" type="password" autocomplete="current-password" placeholder="Enter your password" required>
                    </div>
                    <button class="btn btn-primary w-100" type="submit">Sign in <i class="bi bi-arrow-right ms-1"></i></button>
                </form>
            </div>
            <div class="px-4 px-md-5 pb-4 pb-md-5 pt-0">
                <div class="d-flex align-items-center gap-2 text-secondary" style="font-size: .75rem;">
                    <i class="bi bi-shield-lock"></i><span>Secure access to your office workspace</span>
                </div>
            </div>
        </section>
    </main>
</body>
</html>
