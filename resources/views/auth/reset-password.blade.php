<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Set Password — FoTook</title>
    <link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@600;700;800&amp;family=Inter:wght@400;500;600;700&amp;family=Space+Mono:wght@400;700&amp;display=swap" rel="stylesheet">
    @vite(['resources/css/app.css'])
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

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

        h1 {
            font-size: 24px;
            font-weight: 700;
            letter-spacing: -0.02em;
            margin-bottom: 6px;
        }

        .subtitle {
            font-size: 14px;
            color: #52525b;
            line-height: 1.5;
            margin-bottom: 24px;
        }

        .alert-error {
            background: #fef2f2;
            color: #b91c1c;
            border: 1px solid #fecaca;
            border-radius: 8px;
            padding: 10px 14px;
            font-size: 13px;
            margin-bottom: 18px;
        }

        .field {
            margin-bottom: 16px;
        }

        label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: #27272a;
            margin-bottom: 6px;
        }

        .input-wrap {
            position: relative;
            display: flex;
            align-items: center;
        }

        input {
            width: 100%;
            padding: 11px 12px;
            font-size: 14px;
            border: 1px solid #d4d4d8;
            border-radius: 8px;
            background: #fafafa;
            color: #18181b;
            transition: border-color 0.15s ease, background 0.15s ease, box-shadow 0.15s ease;
        }

        .input-wrap input {
            padding-right: 42px;
        }

        input:focus {
            outline: none;
            background: #ffffff;
            border-color: #18181b;
            box-shadow: 0 0 0 3px rgba(24, 24, 27, 0.08);
        }

        input[readonly] {
            color: #52525b;
            background: #f4f4f5;
            cursor: not-allowed;
        }

        .toggle-password {
            position: absolute;
            right: 8px;
            background: transparent;
            border: none;
            padding: 6px;
            cursor: pointer;
            color: #71717a;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 6px;
            transition: color 0.15s ease, background 0.15s ease;
        }

        .toggle-password:hover {
            color: #18181b;
            background: #f4f4f5;
        }

        .hint {
            font-size: 12px;
            color: #71717a;
            margin-top: 5px;
        }

        .button-dark {
            width: 100%;
            margin-top: 8px;
            padding: 12px 16px;
            font-size: 14px;
            font-weight: 600;
            color: #ffffff;
            background: #18181b;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            transition: background 0.15s ease, transform 0.05s ease;
        }

        .button-dark:hover {
            background: #27272a;
        }

        .button-dark:active {
            transform: scale(0.99);
        }

        .footer-link {
            text-align: center;
            margin-top: 20px;
            font-size: 13px;
        }

        .footer-link a {
            color: #52525b;
            text-decoration: none;
            font-weight: 500;
        }

        .footer-link a:hover {
            color: #18181b;
            text-decoration: underline;
        }
    </style>
</head>
<body class="standalone-auth">
    <div class="card">
        <div class="eyebrow">FoTook</div>
        <h1>Set your password</h1>
        <p class="subtitle">Choose a secure password to activate your administrator account.</p>

        @if ($errors->any())
            <div class="alert-error">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('password.update') }}">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">

            <div class="field">
                <label for="email">Email address</label>
                <input id="email" type="email" name="email" value="{{ old('email', $email) }}" readonly required>
            </div>

            <div class="field">
                <label for="password">New password</label>
                <div class="input-wrap">
                    <input id="password" type="password" name="password" minlength="8" required autocomplete="new-password" placeholder="Enter new password">
                    <button type="button" class="toggle-password" data-target="password" aria-label="Show password">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                            <circle cx="12" cy="12" r="3"></circle>
                        </svg>
                    </button>
                </div>
                <div class="hint">Must be at least 8 characters.</div>
            </div>

            <div class="field">
                <label for="password_confirmation">Confirm password</label>
                <div class="input-wrap">
                    <input id="password_confirmation" type="password" name="password_confirmation" minlength="8" required autocomplete="new-password" placeholder="Re-enter new password">
                    <button type="button" class="toggle-password" data-target="password_confirmation" aria-label="Show password">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                            <circle cx="12" cy="12" r="3"></circle>
                        </svg>
                    </button>
                </div>
            </div>

            <button type="submit" class="button-dark">Save password</button>
        </form>

        <div class="footer-link">
            <a href="{{ route('login') }}">Back to login</a>
        </div>
    </div>

    <script>
        document.querySelectorAll('.toggle-password').forEach(function (button) {
            button.addEventListener('click', function () {
                const input = document.getElementById(this.dataset.target);
                const isHidden = input.type === 'password';
                input.type = isHidden ? 'text' : 'password';
                this.setAttribute('aria-label', isHidden ? 'Hide password' : 'Show password');
                this.innerHTML = isHidden
                    ? '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path><line x1="1" y1="1" x2="23" y2="23"></line></svg>'
                    : '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>';
            });
        });
    </script>
</body>
</html>
