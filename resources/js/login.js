document.addEventListener('DOMContentLoaded', function () {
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
