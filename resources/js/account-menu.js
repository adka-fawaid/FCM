document.addEventListener('DOMContentLoaded', function () {
    var menu = document.querySelector('.account-menu');
    if (!menu) return;

    document.addEventListener('click', function (event) {
        if (menu.open && !menu.contains(event.target)) {
            menu.open = false;
        }
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && menu.open) {
            menu.open = false;
            var trigger = menu.querySelector('.account-trigger');
            if (trigger) trigger.focus();
        }
    });
});
