document.addEventListener('DOMContentLoaded', function () {
    var tabList = document.querySelector('[data-document-tabs]');
    if (!tabList) return;

    var tabs = Array.prototype.slice.call(tabList.querySelectorAll('[data-document-tab]'));
    var panels = Array.prototype.slice.call(document.querySelectorAll('[data-document-panel]'));

    function activate(tab, moveFocus) {
        var key = tab.getAttribute('data-document-tab');
        tabs.forEach(function (item) {
            var active = item === tab;
            item.classList.toggle('is-active', active);
            item.setAttribute('aria-selected', active ? 'true' : 'false');
            item.tabIndex = active ? 0 : -1;
        });
        panels.forEach(function (panel) {
            var active = panel.getAttribute('data-document-panel') === key;
            panel.hidden = !active;
            panel.classList.toggle('is-active', active);
        });
        if (moveFocus) tab.focus();
    }

    tabs.forEach(function (tab, index) {
        tab.addEventListener('click', function () { activate(tab, false); });
        tab.addEventListener('keydown', function (event) {
            var nextIndex = index;
            if (event.key === 'ArrowRight' || event.key === 'ArrowDown') nextIndex = (index + 1) % tabs.length;
            else if (event.key === 'ArrowLeft' || event.key === 'ArrowUp') nextIndex = (index - 1 + tabs.length) % tabs.length;
            else if (event.key === 'Home') nextIndex = 0;
            else if (event.key === 'End') nextIndex = tabs.length - 1;
            else return;
            event.preventDefault();
            activate(tabs[nextIndex], true);
        });
    });
});
