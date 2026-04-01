@extends('layouts.dashboard')

@section('page_kicker', 'Integrations')
@section('page_title', 'Manage credentials')
@section('page_subtitle', 'Update GitHub, Telegram, and WhatsApp credentials independently. Secret values stay hidden in the UI and remain encrypted at rest.')

@section('content')
    <section class="grid">
        <section class="card">
            <form method="POST" action="{{ route('settings.update') }}" class="grid">
                @csrf
                @method('PUT')
                <input type="hidden" name="section" value="github">
                <h2 style="margin-top:0;">GitHub</h2>
                <div style="display:grid;gap:16px;">
                    <label style="display:grid;gap:8px;font-weight:700;">GitHub App ID
                        <input type="text" name="github_app_id" value="{{ old('github_app_id', $settings->github_app_id) }}" style="padding:14px 16px;border:1px solid rgba(23,32,51,.12);border-radius:16px;font:inherit;">
                    </label>
                    <label style="display:grid;gap:8px;font-weight:700;">GitHub App Private Key
                        <textarea name="github_app_private_key" rows="8" placeholder="Paste a new private key only when you want to replace the current one" style="padding:14px 16px;border:1px solid rgba(23,32,51,.12);border-radius:16px;font:inherit;">{{ old('github_app_private_key') }}</textarea>
                        @if ($settings->github_app_private_key)
                            <span style="font-size:.86rem;color:#60708c;">Private key saved and hidden.</span>
                        @endif
                    </label>
                    <label style="display:grid;gap:8px;font-weight:700;">Allowed repositories
                        <textarea name="github_allowed_repositories" rows="3" style="padding:14px 16px;border:1px solid rgba(23,32,51,.12);border-radius:16px;font:inherit;">{{ old('github_allowed_repositories', $settings->github_allowed_repositories) }}</textarea>
                    </label>
                </div>
                <div>
                    <button type="submit" style="border:0;border-radius:18px;padding:14px 18px;background:linear-gradient(135deg,#0f7b6c,#08584d);color:#fff;font:inherit;font-weight:700;cursor:pointer;">Save GitHub settings</button>
                </div>
            </form>
        </section>

        <section class="card">
            <form method="POST" action="{{ route('settings.update') }}" class="grid">
                @csrf
                @method('PUT')
                <input type="hidden" name="section" value="telegram">
                <h2 style="margin-top:0;">Telegram</h2>
                <div style="display:grid;gap:16px;">
                    <label style="display:grid;gap:8px;font-weight:700;">Telegram Bot Token
                        <input type="text" name="telegram_bot_token" value="{{ old('telegram_bot_token') }}" placeholder="Paste a new token only when rotating it" style="padding:14px 16px;border:1px solid rgba(23,32,51,.12);border-radius:16px;font:inherit;">
                        @if ($settings->telegram_bot_token)
                            <span style="font-size:.86rem;color:#60708c;">Token saved and hidden.</span>
                        @endif
                    </label>
                    <label style="display:grid;gap:8px;font-weight:700;">Telegram Webhook Secret
                        <input type="text" name="telegram_webhook_secret" value="{{ old('telegram_webhook_secret') }}" placeholder="Paste a new secret only when rotating it" style="padding:14px 16px;border:1px solid rgba(23,32,51,.12);border-radius:16px;font:inherit;">
                        @if ($settings->telegram_webhook_secret)
                            <span style="font-size:.86rem;color:#60708c;">Secret saved and hidden.</span>
                        @endif
                    </label>
                </div>
                <div>
                    <button type="submit" style="border:0;border-radius:18px;padding:14px 18px;background:linear-gradient(135deg,#0f7b6c,#08584d);color:#fff;font:inherit;font-weight:700;cursor:pointer;">Save Telegram settings</button>
                </div>
            </form>
        </section>

        <section class="card">
            <form method="POST" action="{{ route('settings.update') }}" class="grid">
                @csrf
                @method('PUT')
                <input type="hidden" name="section" value="whatsapp">
                <h2 style="margin-top:0;">WhatsApp</h2>
                <div style="display:grid;gap:16px;">
                    <label style="display:grid;gap:8px;font-weight:700;">WhatsApp Token
                        <input type="text" name="whatsapp_token" value="{{ old('whatsapp_token') }}" placeholder="Paste a new token only when rotating it" style="padding:14px 16px;border:1px solid rgba(23,32,51,.12);border-radius:16px;font:inherit;">
                        @if ($settings->whatsapp_token)
                            <span style="font-size:.86rem;color:#60708c;">Token saved and hidden.</span>
                        @endif
                    </label>
                    <label style="display:grid;gap:8px;font-weight:700;">WhatsApp Phone Number ID
                        <input type="text" name="whatsapp_phone_number_id" value="{{ old('whatsapp_phone_number_id', $settings->whatsapp_phone_number_id) }}" style="padding:14px 16px;border:1px solid rgba(23,32,51,.12);border-radius:16px;font:inherit;">
                    </label>
                    <label style="display:grid;gap:8px;font-weight:700;">WhatsApp Verify Token
                        <input type="text" name="whatsapp_verify_token" value="{{ old('whatsapp_verify_token') }}" placeholder="Paste a new verify token only when rotating it" style="padding:14px 16px;border:1px solid rgba(23,32,51,.12);border-radius:16px;font:inherit;">
                        @if ($settings->whatsapp_verify_token)
                            <span style="font-size:.86rem;color:#60708c;">Verify token saved and hidden.</span>
                        @endif
                    </label>
                </div>
                <div>
                    <button type="submit" style="border:0;border-radius:18px;padding:14px 18px;background:linear-gradient(135deg,#0f7b6c,#08584d);color:#fff;font:inherit;font-weight:700;cursor:pointer;">Save WhatsApp settings</button>
                </div>
            </form>
        </section>

        @if ($errors->any())
            <div class="card" style="border-color:rgba(180,35,24,.18);background:rgba(180,35,24,.05);color:#b42318;">
                {{ $errors->first() }}
            </div>
        @endif
    </section>
@endsection
