@extends('layouts.dashboard')

@section('page_kicker', 'Dashboard')
@section('page_title', 'Review pull requests Chat Bot.')
@section('page_subtitle', 'This dashboard tracks Billy activity across GitHub, Telegram, and WhatsApp while keeping release commands and deployment automation in one place.')

@section('content')
    <main class="grid">
        <section class="hero">
            <p class="eyebrow">WhatsApp + Telegram + GitHub</p>
            <p class="lede">This app receives Telegram and WhatsApp messages, translates them into PR actions, and executes them against GitHub with an auditable command log.</p>
            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:18px;">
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
@endsection
