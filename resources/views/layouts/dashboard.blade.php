<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ config('app.name', 'Billy') }} Dashboard</title>
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css'])
    @else
        <style>
            :root {
                --ink:#172033; --muted:#60708c; --line:rgba(23,32,51,.12); --paper:rgba(255,255,255,.9);
                --accent:#0f7b6c; --sky:#f2f8ff; --shadow:0 24px 60px rgba(16,27,52,.12);
            }
            *{box-sizing:border-box} body{margin:0;min-height:100vh;font-family:"IBM Plex Sans","Segoe UI",sans-serif;color:var(--ink);background:radial-gradient(circle at top left, rgba(96,182,255,.28), transparent 32%), radial-gradient(circle at top right, rgba(55,201,139,.2), transparent 28%), linear-gradient(180deg, #f7fbff 0%, #eff8f4 100%);}
            .shell{display:grid;grid-template-columns:280px 1fr;min-height:100vh}
            .sidebar{padding:28px 20px;border-right:1px solid var(--line);background:rgba(255,255,255,.6);backdrop-filter:blur(12px)}
            .brand{font-size:1.5rem;font-weight:800;margin:0 0 4px}.tag{margin:0 0 24px;color:var(--muted);font-size:.92rem}
            .nav{display:grid;gap:10px}.nav a{padding:14px 16px;border-radius:16px;text-decoration:none;color:var(--ink);font-weight:700;border:1px solid transparent}
            .nav a.active{background:rgba(15,123,108,.1);border-color:rgba(15,123,108,.18);color:var(--accent)}
            .aside-footer{margin-top:24px;padding-top:20px;border-top:1px solid var(--line);display:grid;gap:10px}
            .signout{width:100%;border:1px solid var(--line);background:rgba(255,255,255,.8);border-radius:14px;padding:12px 14px;font:inherit;font-weight:700;cursor:pointer;text-align:left}
            .content{padding:36px}
            .page{width:min(1180px,100%);margin:0 auto}
            .portal-header{display:flex;align-items:flex-start;justify-content:space-between;gap:16px;flex-wrap:wrap;margin-bottom:24px}
            .portal-kicker{margin:0 0 8px;color:var(--accent);font-size:.78rem;font-weight:700;letter-spacing:.14em;text-transform:uppercase}
            .portal-title{margin:0;font-size:clamp(1.55rem,3vw,2.35rem);line-height:1.02}
            .portal-subtitle{margin:8px 0 0;max-width:62ch;color:var(--muted);line-height:1.7}
            .portal-badge{padding:10px 14px;border-radius:999px;border:1px solid var(--line);background:rgba(255,255,255,.84);font-size:.88rem;font-weight:700;color:var(--muted)}
            .flash{margin-bottom:18px;padding:14px 16px;border-radius:16px;background:rgba(15,123,108,.1);color:var(--accent);font-weight:700}
            .card{padding:22px;border:1px solid var(--line);border-radius:24px;background:var(--paper);box-shadow:var(--shadow)}
            .grid{display:grid;gap:18px}
            .portal-footer{margin-top:24px;padding-top:20px;border-top:1px solid var(--line);display:flex;justify-content:space-between;gap:16px;flex-wrap:wrap;color:var(--muted);font-size:.92rem}
            @media (max-width: 900px){.shell{grid-template-columns:1fr}.sidebar{border-right:0;border-bottom:1px solid var(--line)}.content{padding:20px}}
        </style>
    @endif
</head>
<body>
    <div class="shell">
        <aside class="sidebar">
            <p class="brand">Billy</p>
            <p class="tag">Control room</p>
            <nav class="nav">
                <a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard') ? 'active' : '' }}">Dashboard</a>
                <a href="{{ route('settings.edit') }}" class="{{ request()->routeIs('settings.*') ? 'active' : '' }}">Integration Settings</a>
            </nav>
            <div class="aside-footer">
                <div style="color:var(--muted);font-size:.92rem;">{{ auth()->user()?->name }}</div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="signout">Sign out</button>
                </form>
            </div>
        </aside>
        <main class="content">
            <div class="page">
                <header class="portal-header">
                    <div>
                        <p class="portal-kicker">@yield('page_kicker', 'Billy Portal')</p>
                        <h1 class="portal-title">@yield('page_title', 'Operations dashboard')</h1>
                        <p class="portal-subtitle">@yield('page_subtitle', 'Manage Billy integrations, monitor release automation, and keep the chat-driven workflow under control.')</p>
                    </div>
                    <div class="portal-badge">
                        Signed in as {{ auth()->user()?->email }}
                    </div>
                </header>
                @if (session('status'))
                    <div class="flash">{{ session('status') }}</div>
                @endif
                @yield('content')
                <footer class="portal-footer">
                    <span>{{ config('app.name', 'Billy') }} portal</span>
                    <span>Secure chat operations for GitHub, Telegram, and WhatsApp</span>
                </footer>
            </div>
        </main>
    </div>
</body>
</html>
