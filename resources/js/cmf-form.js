document.addEventListener('DOMContentLoaded', function () {
    var form = document.querySelector('[data-cmf-form]');

    if (!form) {
        return;
    }

    var tabs = Array.prototype.slice.call(form.querySelectorAll('[data-tab]'));
    var panels = Array.prototype.slice.call(form.querySelectorAll('[data-panel]'));
    var previous = form.querySelector('[data-previous]');
    var next = form.querySelector('[data-next]');
    var progress = form.querySelector('[data-form-progress]');
    var progressBar = form.querySelector('[data-form-progress-bar]');
    var active = 0;
    var dynamicTables = [];

    function showSection(index) {
        active = index;

        tabs.forEach(function (tab, tabIndex) {
            var selected = tabIndex === index;
            tab.classList.toggle('is-active', selected);
            tab.setAttribute('aria-selected', selected ? 'true' : 'false');
            tab.setAttribute('aria-disabled', 'false');
        });

        panels.forEach(function (panel, panelIndex) {
            var selected = panelIndex === index;
            panel.hidden = !selected;
            panel.classList.toggle('is-active', selected);
        });

        previous.disabled = index === 0;
        next.hidden = index === panels.length - 1;
        progress.textContent = 'Bagian ' + (index + 1) + ' dari ' + panels.length;
        progressBar.style.width = (((index + 1) / panels.length) * 100) + '%';
    }

    tabs.forEach(function (tab, index) {
        tab.addEventListener('click', function () {
            showSection(index);
        });
    });

    previous.addEventListener('click', function () {
        if (active > 0) {
            showSection(active - 1);
        }
    });

    next.addEventListener('click', function () {
        if (active < panels.length - 1) {
            showSection(active + 1);
        }
    });

    form.querySelectorAll('[data-dynamic-table]').forEach(function (table) {
        var body = table.querySelector('[data-table-rows]');
        var template = table.querySelector('[data-row-template]');
        var add = table.querySelector('[data-add-row]');

        function renumber() {
            Array.prototype.slice.call(body.querySelectorAll('[data-table-row]')).forEach(function (row, index) {
                var number = row.querySelector('.row-number');
                if (number) {
                    number.textContent = index + 1;
                }
                row.querySelectorAll('[name]').forEach(function (input) {
                    input.name = input.name.replace(/\]\[\d+\]\[/, '][' + index + '][');
                });
            });
        }

        add.addEventListener('click', function () {
            var index = body.querySelectorAll('[data-table-row]').length;
            var html = template.innerHTML.replace(/__INDEX__/g, index);
            body.insertAdjacentHTML('beforeend', html);
            if (window.initializeMemberComboboxes) window.initializeMemberComboboxes(body.lastElementChild);
            renumber();
        });

        body.addEventListener('click', function (event) {
            var remove = event.target.closest('[data-remove-row]');
            if (remove) {
                remove.closest('[data-table-row]').remove();
                renumber();
            }
        });

        renumber();
        dynamicTables.push({ table: table, body: body, add: add, renumber: renumber });
    });

    var initialSection = 0;
    var storageKey = 'phapros-cmf-unsaved-' + (form.getAttribute('data-cmf-type') || '') + '-' + (form.getAttribute('data-cmf-document-id') || 'new');
    try {
        var stored = window.sessionStorage.getItem(storageKey);
        if (stored) {
            var state = JSON.parse(stored);
            form.dataset.restoring = 'true';

            dynamicTables.forEach(function (entry) {
                var targetCount = state.rows && state.rows[entry.table.getAttribute('data-field-name')];
                if (typeof targetCount !== 'number') return;
                while (entry.body.querySelectorAll('[data-table-row]').length < targetCount) entry.add.click();
                while (entry.body.querySelectorAll('[data-table-row]').length > targetCount) {
                    entry.body.lastElementChild.remove();
                    entry.renumber();
                }
            });

            var values = {};
            (state.fields || []).forEach(function (item) {
                if (!values[item[0]]) values[item[0]] = [];
                values[item[0]].push(item[1]);
            });
            Array.prototype.slice.call(form.elements).forEach(function (field) {
                var name = field.name;
                if (!name || name === '_token' || name === '_method' || name === 'save_action' || name === 'navigate_to' || name === 'cr_id' || name.indexOf('[_empty]') !== -1 || !Object.prototype.hasOwnProperty.call(values, name)) return;

                if (field.type === 'checkbox' || field.type === 'radio') {
                    field.checked = values[name].indexOf(field.value) !== -1;
                } else if (field.type !== 'file' && field.type !== 'submit' && field.type !== 'button') {
                    field.value = values[name][values[name].length - 1];
                }
            });

            if (typeof state.active === 'number') initialSection = state.active;
            form.dataset.restoring = 'false';
        }
    } catch (error) {
        form.dataset.restoring = 'false';
    }

    showSection(Math.max(0, Math.min(initialSection, panels.length - 1)));
});
