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
                --accent:#0f7b6c; --accent-strong:#08584d; --sky:#f2f8ff; --shadow:0 24px 60px rgba(16,27,52,.12);
                --navy:#0d3555; --coral:#c35a4a; --sun:#c99616;
            }
            *{box-sizing:border-box}
            body{margin:0;min-height:100vh;font-family:"IBM Plex Sans","Segoe UI",sans-serif;color:var(--ink);background:radial-gradient(circle at top left, rgba(96,182,255,.28), transparent 32%), radial-gradient(circle at top right, rgba(55,201,139,.2), transparent 28%), linear-gradient(180deg, #f7fbff 0%, #eff8f4 100%)}
            .shell{display:grid;grid-template-columns:280px 1fr;min-height:100vh}
            .sidebar{padding:28px 20px;border-right:1px solid var(--line);background:rgba(255,255,255,.6);backdrop-filter:blur(12px)}
            .brand{font-size:1.5rem;font-weight:800;margin:0 0 4px}
            .tag{margin:0 0 24px;color:var(--muted);font-size:.92rem}
            .nav{display:grid;gap:10px}
            .nav a{padding:14px 16px;border-radius:16px;text-decoration:none;color:var(--ink);font-weight:700;border:1px solid transparent}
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
            .card{padding:22px;border:1px solid var(--line);border-radius:24px;background:var(--paper);backdrop-filter:blur(10px);box-shadow:var(--shadow)}
            .grid{display:grid;gap:18px}
            .portal-footer{margin-top:24px;padding-top:20px;border-top:1px solid var(--line);display:flex;justify-content:space-between;gap:16px;flex-wrap:wrap;color:var(--muted);font-size:.92rem}
            .dashboard-shell{display:grid;gap:22px}
            .hero-panel{position:relative;overflow:hidden;padding:30px;border-radius:30px;border:1px solid rgba(13,53,85,.08);background:radial-gradient(circle at top right, rgba(255,255,255,.2), transparent 28%), linear-gradient(135deg, #0d3555 0%, #0f7b6c 62%, #88dfc8 120%);color:#f6fffd;box-shadow:0 30px 80px rgba(10,35,60,.18)}
            .hero-panel::after{content:"";position:absolute;right:-40px;bottom:-60px;width:220px;height:220px;border-radius:999px;background:rgba(255,255,255,.1);filter:blur(6px)}
            .hero-topline{display:inline-flex;align-items:center;gap:10px;margin-bottom:18px}
            .hero-badge{display:inline-flex;align-items:center;padding:8px 12px;border-radius:999px;background:rgba(255,255,255,.12);font-size:.78rem;font-weight:700;letter-spacing:.12em;text-transform:uppercase}
            .hero-dot{width:9px;height:9px;border-radius:999px;background:#9ff4df;box-shadow:0 0 0 6px rgba(159,244,223,.12)}
            .hero-title{margin:0 0 14px;max-width:10ch;font-size:clamp(1.85rem,3vw,3.2rem);line-height:.92;letter-spacing:-.05em}
            .hero-copy{max-width:60ch;margin:0;color:rgba(246,255,253,.82);line-height:1.75;font-size:1.02rem}
            .hero-rail{margin-top:22px;display:flex;flex-wrap:wrap;gap:12px}
            .rail-chip{display:inline-flex;align-items:center;gap:8px;padding:10px 14px;border-radius:999px;background:rgba(255,255,255,.1);border:1px solid rgba(255,255,255,.14);color:#f6fffd;font-size:.85rem;font-weight:700}
            .stats-grid{display:grid;grid-template-columns:repeat(4, minmax(0,1fr));gap:18px}
            .stat-card{position:relative;overflow:hidden;background:linear-gradient(135deg, rgba(255,255,255,.98), rgba(223,255,242,.78))}
            .stat-card::after{content:"";position:absolute;left:-20px;bottom:-36px;width:110px;height:110px;border-radius:999px;background:rgba(15,123,108,.08)}
            .stat-card.sky::after{background:rgba(34,110,255,.08)}
            .stat-card.sun::after{background:rgba(201,150,22,.09)}
            .stat-card.coral::after{background:rgba(195,90,74,.09)}
            .stat-label{display:block;font-size:.88rem;color:var(--muted)}
            .stat-value{display:block;margin-top:8px;font-size:2.6rem;line-height:1}
            .stat-meta{display:block;margin-top:10px;color:var(--muted);font-size:.86rem}
            .dashboard-main-grid{display:grid;grid-template-columns:minmax(0,1.1fr) minmax(320px,.9fr);gap:18px}
            .stack{display:grid;gap:18px}
            .command-cloud{display:flex;flex-wrap:wrap;gap:10px;margin-bottom:16px}
            .command-chip{display:inline-flex;align-items:center;padding:8px 12px;border-radius:999px;background:rgba(15,123,108,.08);color:var(--accent);font-size:.78rem;font-weight:700;letter-spacing:.04em;text-transform:uppercase}
            .command-list{display:grid;gap:10px}
            .command-item{padding:14px 16px;border-radius:16px;background:linear-gradient(180deg, rgba(242,248,255,.95), rgba(255,255,255,.92));border:1px solid rgba(23,32,51,.08)}
            .command-syntax{display:block;color:var(--ink);font-family:"IBM Plex Mono","SFMono-Regular",monospace;font-size:.92rem;font-weight:700;line-height:1.5}
            .command-description{margin:8px 0 0;color:var(--muted);font-size:.88rem;line-height:1.55}
            .info-grid{display:grid;gap:12px}
            .info-row{display:grid;gap:6px;padding:16px;border-radius:18px;background:linear-gradient(180deg, rgba(255,255,255,.96), rgba(242,248,255,.88));border:1px solid rgba(23,32,51,.08)}
            .info-label{color:var(--muted);font-size:.78rem;font-weight:700;letter-spacing:.08em;text-transform:uppercase}
            .info-value{color:var(--ink);font-family:"IBM Plex Mono","SFMono-Regular",monospace;font-size:.9rem}
            .table-wrap{overflow:auto}
            table{width:100%;border-collapse:collapse}
            th,td{padding:12px 10px;text-align:left;border-bottom:1px solid var(--line);vertical-align:top}
            th{font-size:.78rem;letter-spacing:.06em;text-transform:uppercase;color:var(--muted)}
            .empty{margin:0;color:var(--muted)}
            .channel-badge,.status-badge{display:inline-flex;align-items:center;justify-content:center;padding:7px 10px;border-radius:999px;font-size:.72rem;font-weight:800;letter-spacing:.08em;text-transform:uppercase}
            .channel-badge{background:rgba(15,123,108,.08);color:var(--accent)}
            .channel-badge.telegram{background:rgba(34,110,255,.1);color:#1f67d2}
            .channel-badge.whatsapp{background:rgba(15,123,108,.08);color:var(--accent)}
            .status-badge{background:rgba(15,123,108,.12);color:var(--accent)}
            .status-badge.failed{background:rgba(195,90,74,.14);color:var(--coral)}
            .request-copy{display:inline-block;max-width:38ch;color:var(--ink);font-weight:600;line-height:1.5}
            @media (max-width: 1100px){.stats-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.dashboard-main-grid{grid-template-columns:1fr}}
            @media (max-width: 900px){.shell{grid-template-columns:1fr}.sidebar{border-right:0;border-bottom:1px solid var(--line)}.content{padding:20px}}
            @media (max-width: 720px){.hero-title{max-width:none}.stats-grid{grid-template-columns:1fr}}
        </style>
    @endif
</head>
<body class="bot-shell">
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
