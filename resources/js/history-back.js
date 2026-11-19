if (!window.__cmfHistoryBackLoaded) {
window.__cmfHistoryBackLoaded = true;
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('[data-history-back]').forEach(function (link) {
        link.addEventListener('click', function (event) {
            if (window.history.length > 1 && document.referrer && new URL(document.referrer).origin === window.location.origin) {
                event.preventDefault();
                window.history.back();
            }
        });
    });
});
}
