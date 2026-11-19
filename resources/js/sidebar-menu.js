document.addEventListener('DOMContentLoaded', function () {
    var frame = document.querySelector('[data-app-frame]');
    var toggle = document.querySelector('[data-sidebar-toggle]');
    var close = document.querySelector('[data-sidebar-close]');

    if (!frame || !toggle) {
        return;
    }

    var mobile = window.matchMedia('(max-width: 850px)');
    var key = 'phapros-cmf-sidebar-hidden';
    var stored = null;

    try {
        stored = window.localStorage.getItem(key);
    } catch (error) {
        stored = null;
    }

    function setHidden(hidden, persist) {
        frame.classList.toggle('is-sidebar-hidden', hidden);
        toggle.setAttribute('aria-expanded', hidden ? 'false' : 'true');
        toggle.setAttribute('aria-label', hidden ? 'Buka menu' : 'Sembunyikan menu');

        if (persist) {
            try {
                window.localStorage.setItem(key, hidden ? '1' : '0');
            } catch (error) {
                // Sidebar still works when storage is unavailable.
            }
        }
    }

    setHidden(stored === null ? mobile.matches : stored === '1', false);

    toggle.addEventListener('click', function () {
        setHidden(!frame.classList.contains('is-sidebar-hidden'), true);
    });

    if (close) {
        close.addEventListener('click', function () {
            setHidden(true, true);
        });
    }

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && !frame.classList.contains('is-sidebar-hidden')) {
            setHidden(true, true);
        }
    });

    var entryForm = document.querySelector('[data-cmf-form]');
    if (entryForm) {
        var changed = false;
        var draftKey = 'phapros-cmf-unsaved-' + entryForm.getAttribute('data-cmf-type') + '-' + (entryForm.getAttribute('data-cmf-document-id') || 'new');

        function keepUnsavedForm() {
            var fields = [];
            new FormData(entryForm).forEach(function (value, name) {
                if (typeof value !== 'string' || name === '_token' || name === '_method' || name === 'save_action' || name === 'navigate_to' || name === 'cr_id' || name.indexOf('[_empty]') !== -1) {
                    return;
                }
                fields.push([name, value]);
            });

            var rows = {};
            entryForm.querySelectorAll('[data-dynamic-table]').forEach(function (table) {
                rows[table.getAttribute('data-field-name')] = table.querySelectorAll('[data-table-row]').length;
            });

            var activeTab = entryForm.querySelector('[data-tab].is-active');
            try {
                window.sessionStorage.setItem(draftKey, JSON.stringify({
                    fields: fields,
                    rows: rows,
                    active: activeTab ? Number(activeTab.getAttribute('data-tab')) : 0
                }));
            } catch (error) {
                // Navigation remains available if session storage is blocked.
            }
        }

        entryForm.addEventListener('input', function () { changed = true; });
        entryForm.addEventListener('change', function () { changed = true; });
        entryForm.addEventListener('click', function (event) {
            if (entryForm.dataset.restoring !== 'true' && event.target.closest('[data-add-row], [data-remove-row]')) {
                changed = true;
            }
        });
        entryForm.addEventListener('submit', function () {
            try { window.sessionStorage.removeItem(draftKey); } catch (error) { /* Ignore unavailable storage. */ }
        });
        document.querySelectorAll('[data-cmf-step-link]').forEach(function (step) {
            step.addEventListener('click', function (event) {
                if (!changed) {
                    return;
                }
                keepUnsavedForm();
            });
        });
    }
});
