
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign In | FCM - Phapros</title>
    <link rel="stylesheet" href="{{ mix('css/app.css') }}">
    <script src="{{ mix('js/app.js') }}" defer></script>
    @if ($turnstileConfigured)
        <script nonce="{{ $cspNonce }}" src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
    @endif
</head>
<body class="login-page">
    <main class="login-wrapper">
        <section class="login-card" aria-label="Login">
            <div class="visual-panel">
                <div class="welcome-content">
                    <h1>WELCOME</h1>
                    <h3>Change Management Form <br>App</h3>
                    <p>This application <br> is an internal platform for employees<br>of PT Phapros Tbk.</p>
                </div>
                <span class="circle circle-one" aria-hidden="true"></span>
                <span class="circle circle-two" aria-hidden="true"></span>
                <span class="circle circle-three" aria-hidden="true"></span>
            </div>

            <div class="form-panel">
                <div class="form-content">
                    <header class="form-header">
                        <h2>Sign in</h2>
                        <p>Welcome back! Please enter your details to access your account.</p>
                    </header>

                    @if ($lockoutSeconds > 0 || $errors->any() || !$turnstileConfigured)
                        <div class="error-message{{ $lockoutSeconds > 0 ? ' login-lockout-message' : '' }}" @if ($lockoutSeconds > 0) data-login-lockout data-seconds="{{ $lockoutSeconds }}" @endif role="alert" aria-live="polite">
                            @if ($lockoutSeconds > 0)
                                Terlalu banyak login gagal. Silakan coba lagi dalam <strong data-login-countdown>--:--</strong>.
                            @elseif ($errors->any())
                                {{ $errors->first() }}
                            @else
                                Login belum aktif.
                            @endif
                        </div>
                    @endif

                    <form action="{{ route('login.authenticate') }}" method="POST">
                        @csrf

                        <div class="form-group">
                            <div class="input-wrapper">
                                <svg class="input-icon" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                    <path d="M20 21a8 8 0 0 0-16 0M12 13a5 5 0 1 0 0-10 5 5 0 0 0 0 10Z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
                                </svg>
                                <input
                                    class="form-input"
                                    type="text"
                                    name="nik"
                                    id="nik"
                                    value="{{ old('nik') }}"
                                    required
                                    autofocus
                                    autocomplete="nik"
                                    placeholder="masukkan NIK"
                                    aria-label="Employee ID or NIK"
                                >
                            </div>
                        </div>

                        <div class="form-group">
                            <div class="input-wrapper">
                                <svg class="input-icon" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                    <rect x="4" y="10" width="16" height="11" rx="2" stroke="currentColor" stroke-width="1.8"/>
                                    <path d="M8 10V7a4 4 0 0 1 8 0v3" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
                                </svg>
                                <input
                                    class="form-input"
                                    type="password"
                                    name="password"
                                    id="password"
                                    required
                                    autocomplete="current-password"
                                    placeholder="Password"
                                    aria-label="Password"
                                >
                                <button class="toggle-password" type="button" aria-controls="password" aria-label="Show password">
                                    <svg class="password-eye" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M2.5 12s3.4-6 9.5-6 9.5 6 9.5 6-3.4 6-9.5 6-9.5-6-9.5-6Z"/><circle cx="12" cy="12" r="2.6"/></svg>
                                    <svg class="password-eye-off" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m3 3 18 18M10.6 6.2A10.8 10.8 0 0 1 12 6c6.1 0 9.5 6 9.5 6a16 16 0 0 1-3 3.6M6.2 6.3C3.8 8 2.5 12 2.5 12s3.4 6 9.5 6c1 0 1.9-.2 2.7-.5"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/></svg>
                                </button>
                            </div>
                        </div>

                        @if ($turnstileConfigured)
                            <div class="form-group">
                                <div class="cf-turnstile" data-sitekey="{{ config('services.turnstile.site_key') }}" data-action="login"></div>
                            </div>
                        @endif

                        <button type="submit" class="login-button" @unless ($turnstileConfigured) disabled @endunless>Masuk</button>
                    </form>

                    <footer class="form-footer">Need help? Email <a href="mailto:@phapros.co.id">@phapros.co.id</a></footer>
                </div>
            </div>
        </section>
    </main>
</body>
</html>
