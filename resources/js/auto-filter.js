if (!window.__cmfAutoFilterLoaded) {
window.__cmfAutoFilterLoaded = true;
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('form[data-auto-filter]').forEach(function (form) {
        var timer = null;
        var search = form.querySelector('input[type="search"]');

        if (search) {
            search.addEventListener('input', function () {
                window.clearTimeout(timer);
                timer = window.setTimeout(function () {
                    HTMLFormElement.prototype.submit.call(form);
                }, 350);
            });
        }

        form.querySelectorAll('select, input[type="month"], input[type="date"]').forEach(function (control) {
            control.addEventListener('change', function () {
                window.clearTimeout(timer);
                HTMLFormElement.prototype.submit.call(form);
            });
        });
    });
});
}
