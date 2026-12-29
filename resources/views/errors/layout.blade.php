<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('code', 'Error') — @yield('title', 'Notice') | {{ config('fastmedi.name', 'FastMedi') }}</title>
    <style>
        body { margin:0; font-family: system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif; background:#f8fafc; color:#0f172a; min-height:100vh; display:flex; align-items:center; justify-content:center; padding:1.5rem; }
        .card { background:#fff; border:1px solid #e2e8f0; border-radius:1.25rem; max-width:30rem; width:100%; padding:2.25rem; text-align:center; box-shadow:0 12px 30px -12px rgba(15,23,42,.08); }
        .badge { display:inline-block; background:#f0fdfa; color:#0f766e; border:1px solid #99f6e4; font-weight:700; font-size:.75rem; letter-spacing:.08em; padding:.3rem .8rem; border-radius:9999px; margin-bottom:1rem; }
        h1 { margin:0 0 .6rem; font-size:1.5rem; font-weight:800; letter-spacing:-.02em; }
        p { margin:0 0 1.6rem; color:#475569; font-size:.95rem; line-height:1.55; }
        .actions { display:flex; gap:.75rem; justify-content:center; flex-wrap:wrap; }
        a { text-decoration:none; font-size:.875rem; font-weight:600; padding:.65rem 1.25rem; border-radius:.75rem; transition:background .15s; }
        .primary { background:#0d9488; color:#fff; }
        .primary:hover { background:#0f766e; }
        .secondary { background:#f1f5f9; color:#334155; }
        .secondary:hover { background:#e2e8f0; }
    </style>
</head>
<body>
    <main class="card" role="main">
        <div class="badge">ERROR @yield('code')</div>
        <h1>@yield('title')</h1>
        <p>@yield('message')</p>
        <div class="actions">
            <a class="primary" href="{{ url('/') }}">Return Home</a>
            @auth
                <a class="secondary" href="{{ url('/dashboard') }}">Open Dashboard</a>
            @else
                <a class="secondary" href="{{ url('/login') }}">Sign In</a>
            @endauth
        </div>
    </main>
</body>
</html>
