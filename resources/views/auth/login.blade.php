<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ config('app.name', 'Billy') }} Login</title>
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css'])
    @else
        <style>
            :root {
                --ink: #162133;
                --muted: #64748b;
                --line: rgba(22, 33, 51, .12);
                --paper: rgba(255,255,255,.92);
                --accent: #0d7c69;
                --accent-strong: #09594c;
                --warn: #b42318;
                --bg-a: #eef8ff;
                --bg-b: #ecfff4;
                --shadow: 0 24px 60px rgba(16,27,52,.12);
            }
            * { box-sizing: border-box; }
            body { margin:0; min-height:100vh; font-family:"IBM Plex Sans","Segoe UI",sans-serif; color:var(--ink); background:radial-gradient(circle at top left, rgba(96,182,255,.25), transparent 30%), radial-gradient(circle at bottom right, rgba(55,201,139,.16), transparent 28%), linear-gradient(180deg,var(--bg-a),var(--bg-b)); }
            .wrap { min-height:100vh; display:grid; place-items:center; padding:24px; }
            .panel { width:min(100%, 980px); display:grid; grid-template-columns: 1.1fr .9fr; border:1px solid var(--line); border-radius:28px; overflow:hidden; background:var(--paper); box-shadow:var(--shadow); }
            .intro { padding:40px; background:linear-gradient(160deg, rgba(13,124,105,.95), rgba(11,58,95,.92)); color:#f6fffd; }
            .intro h1 { margin:12px 0; font-size:clamp(2.4rem,5vw,4.6rem); line-height:.95; max-width:8ch; }
            .intro p { margin:0; max-width:34ch; line-height:1.7; color:rgba(246,255,253,.84); }
            .eyebrow { display:inline-block; padding:8px 12px; border-radius:999px; background:rgba(255,255,255,.12); font-size:.78rem; font-weight:700; letter-spacing:.12em; text-transform:uppercase; }
            .commands { margin-top:28px; padding:16px; border-radius:20px; background:rgba(255,255,255,.09); font-family:"IBM Plex Mono","SFMono-Regular",monospace; font-size:.92rem; white-space:pre-line; }
            .form-shell { padding:40px; display:flex; align-items:center; }
            .form-card { width:100%; }
            h2 { margin:0 0 10px; font-size:1.7rem; }
            .sub { margin:0 0 24px; color:var(--muted); line-height:1.6; }
            form { display:grid; gap:16px; }
            label { display:grid; gap:8px; font-size:.92rem; font-weight:600; }
            input[type="email"], input[type="password"] { width:100%; padding:14px 16px; border:1px solid var(--line); border-radius:16px; background:#fff; color:var(--ink); font:inherit; }
            input:focus { outline:2px solid rgba(13,124,105,.18); border-color:var(--accent); }
            .row { display:flex; align-items:center; justify-content:space-between; gap:12px; }
            .check { display:flex; align-items:center; gap:10px; font-size:.92rem; color:var(--muted); }
            .button { border:0; border-radius:16px; padding:14px 18px; background:linear-gradient(135deg, var(--accent), var(--accent-strong)); color:#fff; font:inherit; font-weight:700; cursor:pointer; }
            .error { padding:12px 14px; border-radius:14px; background:rgba(180,35,24,.08); color:var(--warn); font-size:.92rem; }
            @media (max-width: 860px) { .panel { grid-template-columns:1fr; } .intro, .form-shell { padding:28px; } .intro h1 { max-width:none; } }
        </style>
    @endif
</head>
<body>
    <main class="wrap">
        <section class="panel">
            <section class="intro">
                <span class="eyebrow">Billy Control Room</span>
                <h1>Review pull requests by chatting with a bot.</h1>
                <p>Sign in to access the Billy dashboard, check deployment status, and manage the command flow that powers Telegram and WhatsApp release operations.</p>
                <div class="commands">deploy production
check prs main
open pr main from develop
merge #124 squash</div>
            </section>
            <section class="form-shell">
                <div class="form-card">
                    <h2>Sign in</h2>
                    <p class="sub">Use your Billy admin account to access the protected dashboard.</p>

                    @if ($errors->any())
                        <div class="error">{{ $errors->first() }}</div>
                    @endif

                    <form method="POST" action="{{ route('login.store') }}">
                        @csrf
                        <label>
                            Email
                            <input type="email" name="email" value="{{ old('email') }}" autocomplete="email" required>
                        </label>

                        <label>
                            Password
                            <input type="password" name="password" autocomplete="current-password" required>
                        </label>

                        <div class="row">
                            <label class="check">
                                <input type="checkbox" name="remember" value="1" {{ old('remember') ? 'checked' : '' }}>
                                Remember me
                            </label>
                        </div>

                        <button class="button" type="submit">Sign in to Billy</button>
                    </form>
                </div>
            </section>
        </section>
    </main>
</body>
</html>
