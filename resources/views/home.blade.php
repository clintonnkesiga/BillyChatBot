@extends('layouts.dashboard')

@section('page_kicker', 'Dashboard')
@section('page_title', 'Manage Pull Requests Chat Bot')
@section('page_subtitle', 'This dashboard tracks Billy activity across GitHub, Telegram, and WhatsApp while keeping release commands and deployment automation in one place.')

@section('content')
    <main class="dashboard-shell">
        <section class="hero-panel">
            <div class="hero-topline">
                <span class="hero-dot"></span>
                <span class="hero-badge">WhatsApp + Telegram + GitHub</span>
            </div>
            <h1 class="hero-title">Release control, without leaving chat.</h1>
            <p class="hero-copy">Billy watches the release lane, turns chat messages into pull-request actions, and keeps production updates auditable. Review feature work, promote develop into main, and deploy from one control room.</p>
            <div class="hero-rail">
                <span class="rail-chip">Review</span>
                <span class="rail-chip">Promote</span>
                <span class="rail-chip">Deploy</span>
                <span class="rail-chip">Audit</span>
            </div>
        </section>

        <section class="stats-grid">
            <article class="card stat-card">
                <span class="stat-label">Tracked repositories</span>
                <strong class="stat-value">{{ $repositoryCount }}</strong>
                <span class="stat-meta">Repositories Billy can act on</span>
            </article>
            <article class="card stat-card sky">
                <span class="stat-label">Commands executed</span>
                <strong class="stat-value">{{ $commandCount }}</strong>
                <span class="stat-meta">Chat actions recorded in the audit log</span>
            </article>
            <article class="card stat-card sun">
                <span class="stat-label">Portal mode</span>
                <strong class="stat-value">{{ $recentCommands->isEmpty() ? 'Idle' : 'Live' }}</strong>
                <span class="stat-meta">Derived from recent bot activity</span>
            </article>
            <article class="card stat-card coral">
                <span class="stat-label">Current operator</span>
                <strong class="stat-value">{{ $user?->name ? \Illuminate\Support\Str::limit($user->name, 12) : 'Admin' }}</strong>
                <span class="stat-meta">Authenticated portal session</span>
            </article>
        </section>

        <section class="dashboard-main-grid">
            <article class="card">
                <h2>Command deck</h2>
                <div class="command-cloud">
                    <span class="command-chip">review</span>
                    <span class="command-chip">promotion</span>
                    <span class="command-chip">deploy</span>
                    <span class="command-chip">audit</span>
                </div>
                <div class="command-list">
                    @foreach ($commandReference as $command)
                        <div class="command-item">
                            <code class="command-syntax">{{ is_array($command) ? ($command['command'] ?? '') : $command }}</code>
                            @if (is_array($command) && ! empty($command['description']))
                                <p class="command-description">{{ $command['description'] }}</p>
                            @endif
                        </div>
                    @endforeach
                </div>
            </article>

            <aside class="stack">
                <section class="card">
                    <h2>Webhook endpoints</h2>
                    <div class="info-grid">
                        <div class="info-row">
                            <span class="info-label">Telegram</span>
                            <span class="info-value">POST /webhooks/telegram</span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">WhatsApp verify</span>
                            <span class="info-value">GET /webhooks/whatsapp</span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">WhatsApp receive</span>
                            <span class="info-value">POST /webhooks/whatsapp</span>
                        </div>
                    </div>
                </section>

                <section class="card">
                    <h2>Suggested flow</h2>
                    <div class="info-grid">
                        <div class="info-row">
                            <span class="info-label">Feature review</span>
                            <span class="info-value">check prs develop</span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Promote release</span>
                            <span class="info-value">open pr main from develop</span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Production</span>
                            <span class="info-value">deploy production</span>
                        </div>
                    </div>
                </section>
            </aside>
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
                                    <td><span class="channel-badge {{ $command->channel }}">{{ $command->channel }}</span></td>
                                    <td>{{ $command->action }}</td>
                                    <td><span class="status-badge {{ $command->status }}">{{ $command->status }}</span></td>
                                    <td><span class="request-copy">{{ $command->request_text }}</span></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </main>
@endsection
