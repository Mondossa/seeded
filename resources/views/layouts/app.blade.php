<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" style="height:100%;background:#09090b;">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', config('app.name', 'Seededa')) — Tournament Manager</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/htmx.org@2.0.0"></script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        /* ── Design Tokens ── */
        :root {
            --c-bg:          #09090b;
            --c-surface:     #111113;
            --c-surface-2:   #18181b;
            --c-border:      #27272a;
            --c-border-2:    #3f3f46;
            --c-text:        #fafafa;
            --c-text-2:      #a1a1aa;
            --c-text-3:      #52525b;
            --c-violet:      #7c3aed;
            --c-violet-h:    #6d28d9;
            --c-violet-dim:  rgba(124,58,237,.1);
            --radius:        8px;
            --radius-lg:     12px;
        }

        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        html, body { height: 100%; }

        body {
            background: var(--c-bg);
            color: var(--c-text);
            font-family: 'Inter', system-ui, sans-serif;
            font-size: 14px;
            line-height: 1.6;
            -webkit-font-smoothing: antialiased;
        }

        /* ── Typography ── */
        h1, h2, h3, h4 { font-weight: 600; letter-spacing: -.025em; line-height: 1.25; color: var(--c-text); }
        h1 { font-size: 1.75rem; }
        h2 { font-size: 1.25rem; }
        h3 { font-size: 1rem; }
        p  { color: var(--c-text-2); }
        a  { color: inherit; text-decoration: none; }

        /* ── Layout ── */
        .wrap { max-width: 1200px; margin: 0 auto; padding: 0 1.5rem; }

        /* ── Card ── */
        .card {
            background: var(--c-surface);
            border: 1px solid var(--c-border);
            border-radius: var(--radius-lg);
        }

        /* ── Buttons ── */
        .btn {
            display: inline-flex; align-items: center; justify-content: center; gap: .375rem;
            font-family: inherit; font-size: .8125rem; font-weight: 500;
            padding: .4375rem .875rem; border-radius: var(--radius);
            border: 1px solid transparent; cursor: pointer;
            transition: background .15s, border-color .15s, color .15s;
            white-space: nowrap; text-decoration: none;
        }
        .btn:disabled { opacity: .4; cursor: not-allowed; pointer-events: none; }
        .btn-sm { padding: .3125rem .625rem; font-size: .75rem; border-radius: 6px; }
        .btn-lg { padding: .625rem 1.25rem; font-size: .9375rem; border-radius: var(--radius-lg); }
        .btn-block { width: 100%; justify-content: center; }

        .btn-primary   { background: var(--c-violet);   color: #fff; border-color: var(--c-violet); }
        .btn-primary:hover { background: var(--c-violet-h); border-color: var(--c-violet-h); }

        .btn-secondary { background: transparent; color: var(--c-text-2); border-color: var(--c-border); }
        .btn-secondary:hover { background: var(--c-surface-2); color: var(--c-text); border-color: var(--c-border-2); }

        .btn-ghost { background: transparent; color: var(--c-text-2); border-color: transparent; }
        .btn-ghost:hover { background: var(--c-surface-2); color: var(--c-text); }

        /* ── Form ── */
        .field { display: flex; flex-direction: column; gap: .375rem; }
        .label { font-size: .8125rem; font-weight: 500; color: var(--c-text-2); }
        .input {
            width: 100%; padding: .5625rem .75rem;
            background: var(--c-surface); border: 1px solid var(--c-border);
            border-radius: var(--radius); color: var(--c-text);
            font-family: inherit; font-size: .875rem;
            transition: border-color .15s; outline: none;
        }
        .input:focus { border-color: var(--c-violet); }
        .input::placeholder { color: var(--c-text-3); }
        .input.has-error { border-color: #ef4444; }
        .error-msg { font-size: .75rem; color: #f87171; }

        /* ── Badge / Status ── */
        .badge {
            display: inline-flex; align-items: center; gap: .375rem;
            font-size: .6875rem; font-weight: 500;
            padding: .2rem .5rem; border-radius: 100px;
            border: 1px solid transparent;
        }
        .badge-dot { width: 5px; height: 5px; border-radius: 50%; flex-shrink: 0; }
        .badge-default { background: #18181b; color: var(--c-text-3); border-color: var(--c-border); }
        .badge-default .badge-dot { background: var(--c-text-3); }
        .badge-blue    { background: rgba(30,58,138,.18); color: #93c5fd; border-color: rgba(59,130,246,.2); }
        .badge-blue    .badge-dot { background: #3b82f6; }
        .badge-violet  { background: rgba(76,29,149,.18); color: #c4b5fd; border-color: rgba(139,92,246,.2); }
        .badge-violet  .badge-dot { background: #8b5cf6; }
        .badge-amber   { background: rgba(120,53,15,.18); color: #fcd34d; border-color: rgba(245,158,11,.2); }
        .badge-amber   .badge-dot { background: #f59e0b; }
        .badge-green   { background: rgba(6,78,59,.18);  color: #6ee7b7; border-color: rgba(16,185,129,.2); }
        .badge-green   .badge-dot { background: #10b981; }

        /* ── Flash ── */
        .flash { display: flex; align-items: center; gap: .625rem; padding: .75rem 1rem; border-radius: var(--radius); font-size: .8125rem; border: 1px solid transparent; }
        .flash-ok    { background: rgba(5,46,22,.5);    color: #86efac; border-color: #14532d; }
        .flash-error { background: rgba(69,10,10,.4);   color: #fca5a5; border-color: #450a0a; }

        /* ── Divider ── */
        hr.divider { border: none; border-top: 1px solid var(--c-border); }

        /* ── Responsive helpers ── */
        .hide-sm { }
        @media (max-width: 768px) {
            .hide-sm { display: none !important; }
            .show-sm { display: flex !important; }
            .wrap    { padding: 0 1rem; }
        }
        @media (min-width: 769px) { .show-sm { display: none !important; } }
    </style>
</head>
<body style="display:flex;flex-direction:column;min-height:100vh;">

    {{-- ── Navigation ── --}}
    <header style="background:var(--c-surface);border-bottom:1px solid var(--c-border);position:sticky;top:0;z-index:50;">
        <div class="wrap" style="display:flex;align-items:center;justify-content:space-between;height:52px;">

            {{-- Logo + nav links --}}
            <div style="display:flex;align-items:center;gap:1.5rem;">
                <a href="{{ url('/') }}" style="display:flex;align-items:center;gap:.5rem;font-weight:600;font-size:.9375rem;letter-spacing:-.02em;color:var(--c-text);">
                    <span style="width:22px;height:22px;background:var(--c-violet);border-radius:5px;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/></svg>
                    </span>
                    Seededa
                </a>
                @auth
                <nav class="hide-sm" style="display:flex;align-items:center;gap:.125rem;">
                    <a href="{{ route('dashboard') }}"
                       style="padding:.3rem .625rem;border-radius:6px;font-size:.8125rem;transition:all .15s;color:{{ Request::routeIs('dashboard') ? 'var(--c-text)' : 'var(--c-text-2)' }};background:{{ Request::routeIs('dashboard') ? 'var(--c-surface-2)' : 'transparent' }};">
                        Dashboard
                    </a>
                    <a href="{{ route('tournaments.create') }}"
                       style="padding:.3rem .625rem;border-radius:6px;font-size:.8125rem;transition:all .15s;color:{{ Request::routeIs('tournaments.create') ? 'var(--c-text)' : 'var(--c-text-2)' }};background:{{ Request::routeIs('tournaments.create') ? 'var(--c-surface-2)' : 'transparent' }};">
                        New Tournament
                    </a>
                </nav>
                @endauth
            </div>

            {{-- Right --}}
            <div style="display:flex;align-items:center;gap:.75rem;">
                @auth
                    <span class="hide-sm" style="font-size:.8125rem;color:var(--c-text-3);">{{ Auth::user()->name }}</span>
                    <form method="POST" action="{{ route('logout') }}" style="display:inline;">
                        @csrf
                        <button type="submit" class="btn btn-secondary btn-sm">Sign out</button>
                    </form>
                    {{-- Mobile burger --}}
                    <button class="btn btn-ghost btn-sm show-sm" id="burgerBtn" aria-label="Menu" onclick="toggleMobileNav()" style="padding:.375rem;">
                        <svg id="iconMenu" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
                        <svg id="iconClose" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="display:none;"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                    </button>
                @else
                    <a href="{{ route('login') }}" class="btn btn-ghost btn-sm">Sign in</a>
                    <a href="{{ route('register') }}" class="btn btn-primary btn-sm">Get started</a>
                @endauth
            </div>
        </div>

        {{-- Mobile nav --}}
        @auth
        <div id="mobileNav" style="display:none;border-top:1px solid var(--c-border);padding:.75rem 1rem 1rem;">
            <a href="{{ route('dashboard') }}" style="display:block;padding:.5rem .5rem;font-size:.875rem;color:var(--c-text-2);border-radius:6px;">Dashboard</a>
            <a href="{{ route('tournaments.create') }}" style="display:block;padding:.5rem .5rem;font-size:.875rem;color:var(--c-text-2);border-radius:6px;">New Tournament</a>
            <hr class="divider" style="margin:.75rem 0;">
            <span style="display:block;padding:.25rem .5rem;font-size:.75rem;color:var(--c-text-3);">Signed in as {{ Auth::user()->name }}</span>
        </div>
        @endauth
    </header>

    {{-- ── Main ── --}}
    <main style="flex:1;">
        <div class="wrap" style="padding-top:2rem;padding-bottom:3rem;">
            @if(session('success'))
                <div class="flash flash-ok" style="margin-bottom:1.5rem;">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink:0"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                    {{ session('success') }}
                </div>
            @endif
            @if(session('error'))
                <div class="flash flash-error" style="margin-bottom:1.5rem;">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink:0"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                    {{ session('error') }}
                </div>
            @endif

            @yield('content')
        </div>
    </main>

    {{-- ── Footer ── --}}
    <footer style="border-top:1px solid var(--c-border);padding:1.25rem 0;text-align:center;">
        <p style="font-size:.75rem;color:var(--c-text-3);">© {{ date('Y') }} Seededa · Precision bracket management</p>
    </footer>

    <script>
        function toggleMobileNav() {
            const nav = document.getElementById('mobileNav');
            const open = nav.style.display === 'none' || nav.style.display === '';
            nav.style.display = open ? 'block' : 'none';
            document.getElementById('iconMenu').style.display  = open ? 'none'  : '';
            document.getElementById('iconClose').style.display = open ? ''      : 'none';
        }
        document.addEventListener('click', function(e) {
            const nav = document.getElementById('mobileNav');
            const btn = document.getElementById('burgerBtn');
            if (nav && btn && !nav.contains(e.target) && !btn.contains(e.target)) {
                nav.style.display = 'none';
                document.getElementById('iconMenu').style.display  = '';
                document.getElementById('iconClose').style.display = 'none';
            }
        });
    </script>
    @stack('scripts')
</body>
</html>
