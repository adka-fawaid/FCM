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
    });

    showSection(0);
});
