document.addEventListener('DOMContentLoaded', function () {
    var lockout = document.querySelector('[data-login-lockout]');
    var loginForm = document.querySelector('.form-panel form');

    if (lockout && loginForm) {
        var seconds = Math.max(0, parseInt(lockout.getAttribute('data-seconds'), 10) || 0);
        var countdown = lockout.querySelector('[data-login-countdown]');
        var controls = loginForm.querySelectorAll('button, input, select, textarea');
        loginForm.classList.add('is-locked');

        Array.prototype.forEach.call(controls, function (control) {
            control.dataset.lockoutWasDisabled = control.disabled ? '1' : '0';
            control.disabled = true;
        });

        loginForm.addEventListener('submit', function (event) {
            if (seconds > 0) {
                event.preventDefault();
            }
        });

        var updateCountdown = function () {
            if (countdown) {
                var minutes = Math.floor(seconds / 60);
                var remainingSeconds = seconds % 60;
                countdown.textContent = String(minutes).padStart(2, '0') + ':' + String(remainingSeconds).padStart(2, '0');
            }

            if (seconds <= 0) {
                lockout.remove();
                loginForm.classList.remove('is-locked');
                Array.prototype.forEach.call(controls, function (control) {
                    control.disabled = control.dataset.lockoutWasDisabled === '1';
                    delete control.dataset.lockoutWasDisabled;
                });

                if (window.turnstile && typeof window.turnstile.reset === 'function') {
                    window.turnstile.reset();
                }

                return;
            }

            seconds -= 1;
            window.setTimeout(updateCountdown, 1000);
        };

        updateCountdown();
    }

    var toggle = document.querySelector('.toggle-password');
    var password = document.getElementById('password');

    if (!toggle || !password) {
        return;
    }

    toggle.addEventListener('click', function () {
        var showPassword = password.type === 'password';

        password.type = showPassword ? 'text' : 'password';
        toggle.classList.toggle('is-visible', showPassword);
        toggle.setAttribute('aria-label', showPassword ? 'Hide password' : 'Show password');
    });
});
