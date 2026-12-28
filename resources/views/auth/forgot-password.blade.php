<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password — FoTook</title>
    <link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@600;700;800&amp;family=Inter:wght@400;500;600;700&amp;family=Space+Mono:wght@400;700&amp;display=swap" rel="stylesheet">
    @vite(['resources/css/app.css'])
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Inter, sans-serif;
            background: #f4f4f5;
            color: #18181b;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
        }
        .card {
            background: #ffffff;
            width: 100%;
            max-width: 420px;
            padding: 36px 32px;
            border-radius: 14px;
            border: 1px solid #e4e4e7;
            box-shadow: 0 12px 32px rgba(0, 0, 0, 0.06);
        }
        .eyebrow {
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.1em;
            text-transform: uppercase;
            color: #71717a;
            margin-bottom: 8px;
        }
        h1 { font-size: 24px; font-weight: 700; letter-spacing: -0.02em; margin-bottom: 6px; }
        .subtitle { font-size: 14px; color: #52525b; line-height: 1.5; margin-bottom: 24px; }
        .alert-success {
            background: #f0fdf4; color: #166534; border: 1px solid #bbf7d0;
            border-radius: 8px; padding: 10px 14px; font-size: 13px; margin-bottom: 18px;
        }
        .alert-error {
            background: #fef2f2; color: #b91c1c; border: 1px solid #fecaca;
            border-radius: 8px; padding: 10px 14px; font-size: 13px; margin-bottom: 18px;
        }
        .field { margin-bottom: 16px; }
        label { display: block; font-size: 13px; font-weight: 600; color: #27272a; margin-bottom: 6px; }
        input {
            width: 100%; padding: 11px 12px; font-size: 14px; border: 1px solid #d4d4d8;
            border-radius: 8px; background: #fafafa; color: #18181b;
        }
        input:focus {
            outline: none; background: #ffffff; border-color: #18181b;
            box-shadow: 0 0 0 3px rgba(24, 24, 27, 0.08);
        }
        .button-dark {
            width: 100%; margin-top: 8px; padding: 12px 16px; font-size: 14px; font-weight: 600;
            color: #ffffff; background: #18181b; border: none; border-radius: 8px; cursor: pointer;
        }
        .button-dark:hover { background: #27272a; }
        .footer-link { text-align: center; margin-top: 20px; font-size: 13px; }
        .footer-link a { color: #52525b; text-decoration: none; font-weight: 500; }
        .footer-link a:hover { color: #18181b; text-decoration: underline; }
    </style>
</head>
<body class="standalone-auth">
    <div class="card">
        <div class="eyebrow">FoTook</div>
        <h1>Forgot password?</h1>
        <p class="subtitle">Enter your email and we'll send you a link to set a new password.</p>

        @if (session('status'))
            <div class="alert-success">{{ session('status') }}</div>
        @endif

        @if ($errors->any())
            <div class="alert-error">{{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ route('password.email') }}">
            @csrf
            <div class="field">
                <label for="email">Email address</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus placeholder="you@example.com">
            </div>
            <button type="submit" class="button-dark">Send reset link</button>
        </form>

        <div class="footer-link">
            <a href="{{ route('login') }}">Back to login</a>
        </div>
    </div>
</body>
</html>
