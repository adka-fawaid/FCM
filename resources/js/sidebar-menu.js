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
        entryForm.addEventListener('input', function () { changed = true; });
        entryForm.addEventListener('change', function () { changed = true; });
        entryForm.addEventListener('click', function (event) {
            if (event.target.closest('[data-add-row], [data-remove-row]')) {
                changed = true;
            }
        });
        document.querySelectorAll('[data-cmf-step-link]').forEach(function (step) {
            step.addEventListener('click', function (event) {
                if (!changed) {
                    return;
                }

                event.preventDefault();
                var saveAction = entryForm.querySelector('[name="save_action"]');
                var navigateTo = entryForm.querySelector('[name="navigate_to"]');
                saveAction.value = 'draft';
                navigateTo.value = step.getAttribute('data-cmf-step-target');
                entryForm.submit();
            });
        });
    }
});
