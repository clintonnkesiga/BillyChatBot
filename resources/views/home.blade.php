<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ config('app.name', 'Billy') }} PR Bot</title>
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css'])
    @else
        <style>
            :root {
                --ink: #172033;
                --muted: #60708c;
                --line: rgba(23, 32, 51, 0.12);
                --paper: rgba(255, 255, 255, 0.88);
                --sky: #f2f8ff;
                --mint: #dffff2;
                --accent: #0f7b6c;
                --shadow: 0 24px 60px rgba(16, 27, 52, 0.12);
            }
            * { box-sizing: border-box; }
            body { margin: 0; min-height: 100vh; font-family: "IBM Plex Sans", "Segoe UI", sans-serif; color: var(--ink); background: radial-gradient(circle at top left, rgba(96, 182, 255, 0.28), transparent 32%), radial-gradient(circle at top right, rgba(55, 201, 139, 0.2), transparent 28%), linear-gradient(180deg, #f7fbff 0%, #eff8f4 100%); }
            .bot-page { width: min(1120px, calc(100% - 32px)); margin: 0 auto; padding: 48px 0 72px; }
            .hero { margin-bottom: 28px; }
            .eyebrow { margin: 0 0 12px; font-size: .78rem; font-weight: 700; letter-spacing: .14em; text-transform: uppercase; color: var(--accent); }
            .hero h1 { margin: 0; max-width: 12ch; font-size: clamp(2.6rem, 6vw, 5.6rem); line-height: .94; }
            .lede { max-width: 60ch; font-size: 1.05rem; line-height: 1.7; color: var(--muted); }
            .hero-grid, .grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 18px; }
            .grid { margin-bottom: 18px; }
            .card { padding: 22px; border: 1px solid var(--line); border-radius: 24px; background: var(--paper); box-shadow: var(--shadow); }
            .stat-card { background: linear-gradient(135deg, rgba(255, 255, 255, 0.92), rgba(223, 255, 242, 0.82)); }
            .stat-label { display: block; font-size: .88rem; color: var(--muted); }
            .stat-value { display: block; margin-top: 8px; font-size: 2.6rem; line-height: 1; }
            h2 { margin-top: 0; margin-bottom: 12px; font-size: 1.1rem; }
            pre { margin: 0; padding: 16px; overflow: auto; border-radius: 18px; background: var(--sky); font-family: "IBM Plex Mono", "SFMono-Regular", monospace; font-size: .92rem; line-height: 1.6; }
            .table-wrap { overflow: auto; }
            table { width: 100%; border-collapse: collapse; }
            th, td { padding: 12px 10px; text-align: left; border-bottom: 1px solid var(--line); vertical-align: top; }
            th { font-size: .78rem; letter-spacing: .06em; text-transform: uppercase; color: var(--muted); }
            .empty { margin: 0; color: var(--muted); }
            code { font-family: "IBM Plex Mono", "SFMono-Regular", monospace; }
        </style>
    @endif
</head>
<body class="bot-shell">
    <main class="bot-page">
        <section class="hero">
            <p class="eyebrow">WhatsApp + Telegram + GitHub</p>
            <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:16px;flex-wrap:wrap;">
                <div>
            <h1>Review pull requests by chatting with a bot.</h1>
            <p class="lede">This app receives Telegram and WhatsApp messages, translates them into PR actions, and executes them against GitHub with an auditable command log.</p>
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" style="border:1px solid rgba(23,32,51,.12);background:rgba(255,255,255,.8);border-radius:999px;padding:12px 16px;font:inherit;font-weight:700;color:#172033;cursor:pointer;">
                        Sign out{{ $user ? ' · '.$user->name : '' }}
                    </button>
                </form>
            </div>
            <div class="hero-grid">
                <article class="card stat-card">
                    <span class="stat-label">Tracked repositories</span>
                    <strong class="stat-value">{{ $repositoryCount }}</strong>
                </article>
                <article class="card stat-card">
                    <span class="stat-label">Commands executed</span>
                    <strong class="stat-value">{{ $commandCount }}</strong>
                </article>
            </div>
        </section>

        <section class="grid">
            <article class="card">
                <h2>Commands</h2>
                <pre>{{ implode("\n", $commandReference) }}</pre>
            </article>

            <article class="card">
                <h2>Webhook endpoints</h2>
                <pre>POST /webhooks/telegram
GET  /webhooks/whatsapp
POST /webhooks/whatsapp</pre>
            </article>
        </section>

        <section class="card">
            <h2>Recent command log</h2>
            @if($recentCommands->isEmpty())
                <p class="empty">No bot activity yet. Point Telegram or WhatsApp to the webhook endpoints and send <code>help</code>.</p>
            @else
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>When</th>
                                <th>Channel</th>
                                <th>Action</th>
                                <th>Status</th>
                                <th>Request</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($recentCommands as $command)
                                <tr>
                                    <td>{{ $command->executed_at?->diffForHumans() }}</td>
                                    <td>{{ $command->channel }}</td>
                                    <td>{{ $command->action }}</td>
                                    <td>{{ $command->status }}</td>
                                    <td>{{ $command->request_text }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </main>
</body>
</html>
