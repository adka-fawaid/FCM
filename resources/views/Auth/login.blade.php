
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign In | FCM - Phapros</title>
    <link rel="stylesheet" href="{{ mix('css/app.css') }}">
    <script src="{{ mix('js/app.js') }}" defer></script>
</head>
<body class="login-page">
    <main class="login-wrapper">
        <section class="login-card" aria-label="Login">
            <div class="visual-panel">
                <div class="welcome-content">
                    <h1>WELCOME</h1>
                    <h3>Change Management Form App</h3>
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

                    @if ($errors->any())
                        <div class="error-message" role="alert">
                            {{ $errors->first() }}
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
                                <button class="toggle-password" type="button" aria-controls="password" aria-label="Show password">SHOW</button>
                            </div>
                        </div>

                        <button type="submit" class="login-button">Sign in</button>
                    </form>

                    <footer class="form-footer">Need help? Email <a href="mailto:@phapros.co.id">@phapros.co.id</a></footer>
                </div>
            </div>
        </section>
    </main>

    <script>
        document.querySelector('.toggle-password').addEventListener('click', function () {
            const password = document.getElementById('password');
            const show = password.type === 'password';
            password.type = show ? 'text' : 'password';
            this.textContent = show ? 'HIDE' : 'SHOW';
            this.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
        });
    </script>
</body>
</html>
