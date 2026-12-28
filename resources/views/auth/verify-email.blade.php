<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#4F5330">
    <title>Verify your email · FoTook</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@700;800&family=Inter:wght@400;500;600;700&family=Space+Mono:wght@400;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css'])
    <style>
        body{display:grid;min-height:100vh;place-items:center;padding:24px;background:#EEE7D7;color:#2F321E;font-family:Inter,sans-serif}
        .verify-card{width:min(100%,480px);padding:clamp(24px,6vw,42px);border:1px solid #D8D0BE;border-radius:16px;background:#F7F3EA;box-shadow:0 18px 48px rgb(79 83 48 / 10%)}
        .verify-brand{color:#4F5330;font-family:"Barlow Condensed",sans-serif;font-size:30px;font-weight:800;letter-spacing:-.03em;text-transform:uppercase}
        .verify-eyebrow{margin:22px 0 8px;color:#6B6D52;font:700 11px "Space Mono",monospace;letter-spacing:.12em;text-transform:uppercase}
        h1{margin:0;color:#4F5330;font-family:"Barlow Condensed",sans-serif;font-size:clamp(34px,8vw,48px);line-height:1;text-transform:uppercase}
        .verify-copy{margin:14px 0 22px;color:#5C5F5B;font-size:14px;line-height:1.7}
        .verify-email{color:#4F5330;font-weight:700;overflow-wrap:anywhere}
        .verify-alert{padding:11px 13px;margin:0 0 16px;border:1px solid #D8D0BE;border-radius:8px;color:#4F5330;background:#EEE7D7;font-size:13px}
        .verify-alert.error{border-color:#E2C2BA;color:#B5533C;background:#F6E9E6}
        .verify-actions{display:grid;gap:10px}
        .verify-actions .button{width:100%;min-height:46px}
        .verify-actions .button-dark{border-color:#4F5330;background:#4F5330;color:#F7F3EA}
        .verify-actions .button-dark:hover{background:#3B3E23}
        .verify-actions .button-outline{border-color:#4F5330;color:#4F5330;background:transparent}
    </style>
</head>
<body>
    <main class="verify-card">
        <a class="verify-brand" href="{{ route('home') }}">FoTook</a>
        <p class="verify-eyebrow">One last step</p>
        <h1>Verify your email</h1>
        <p class="verify-copy">We sent a verification link to <span class="verify-email">{{ auth()->user()->email }}</span>. Open the email and follow the link to continue to your account.</p>

        @if (session('status'))
            <p class="verify-alert" role="status">{{ session('status') }}</p>
        @endif
        @if ($errors->any())
            <p class="verify-alert error" role="alert">{{ $errors->first() }}</p>
        @endif

        <div class="verify-actions">
            <form method="POST" action="{{ route('verification.send') }}">
                @csrf
                <button class="button button-dark" type="submit">Resend verification email</button>
            </form>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="button button-outline" type="submit">Log out</button>
            </form>
        </div>
    </main>
</body>
</html>
