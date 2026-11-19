if (!window.__cmfThemeSwitchLoaded) {
window.__cmfThemeSwitchLoaded = true;
document.addEventListener('DOMContentLoaded', function () {
    var root = document.documentElement;
    var savedTheme = window.localStorage.getItem('cmf-theme');
    var initialTheme = savedTheme === 'dark' ? 'dark' : 'light';

    function setTheme(theme) {
        root.setAttribute('data-theme', theme);
        window.localStorage.setItem('cmf-theme', theme);
        var toggle = document.querySelector('[data-theme-toggle]');
        if (!toggle) return;
        var nextTheme = theme === 'dark' ? 'light' : 'dark';
        toggle.setAttribute('aria-label', 'Ganti ke tema ' + (nextTheme === 'dark' ? 'gelap' : 'terang'));
        toggle.setAttribute('title', 'Ganti ke tema ' + (nextTheme === 'dark' ? 'gelap' : 'terang'));
        toggle.setAttribute('data-current-theme', theme);
    }

    setTheme(initialTheme);
    var toggle = document.querySelector('[data-theme-toggle]');
    if (toggle) toggle.addEventListener('click', function () {
        setTheme(root.getAttribute('data-theme') === 'dark' ? 'light' : 'dark');
    });
});
}
