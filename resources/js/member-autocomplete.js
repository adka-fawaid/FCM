window.initializeMemberComboboxes = function (container) {
    (container || document).querySelectorAll('[data-member-combobox]').forEach(function (combobox) {
        if (combobox.dataset.memberAutocompleteReady === 'true') return;
        combobox.dataset.memberAutocompleteReady = 'true';
        var input = combobox.querySelector('[data-member-search]');
        var value = combobox.querySelector('[data-member-value]');
        var options = Array.prototype.slice.call(combobox.querySelectorAll('[data-member-option]'));
        var list = combobox.querySelector('[data-member-options]');
        if (!input || !value || !list) return;

        var selectedOption = options.find(function (option) { return option.dataset.value === value.value; });
        if (selectedOption) input.value = selectedOption.dataset.label;
        else if (value.value) input.value = value.value;

        function filterOptions() {
            var query = input.value.trim().toLocaleLowerCase();
            var visible = 0;
            options.forEach(function (option) {
                var matches = query === '' || option.dataset.label.toLocaleLowerCase().indexOf(query) !== -1;
                option.hidden = !matches;
                if (matches) visible++;
            });
            list.hidden = visible === 0;
            input.setAttribute('aria-expanded', visible ? 'true' : 'false');
        }

        input.addEventListener('focus', filterOptions);
        input.addEventListener('input', function () {
            value.value = input.value;
            filterOptions();
        });
        input.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') { list.hidden = true; input.setAttribute('aria-expanded', 'false'); return; }
            if (event.key === 'ArrowDown' && !list.hidden) {
                var first = options.find(function (option) { return !option.hidden; });
                if (first) { event.preventDefault(); first.focus(); }
            }
        });
        options.forEach(function (option) {
            option.addEventListener('mousedown', function (event) { event.preventDefault(); });
            option.addEventListener('click', function () {
                input.value = option.dataset.label;
                value.value = option.dataset.value;
                list.hidden = true;
                input.setAttribute('aria-expanded', 'false');
                input.focus();
                value.dispatchEvent(new Event('change', { bubbles: true }));
            });
            option.addEventListener('keydown', function (event) {
                if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
                    event.preventDefault();
                    var direction = event.key === 'ArrowDown' ? 1 : -1;
                    var visibleOptions = options.filter(function (candidate) { return !candidate.hidden; });
                    var currentIndex = visibleOptions.indexOf(option);
                    var next = visibleOptions[currentIndex + direction];
                    if (next) next.focus(); else input.focus();
                } else if (event.key === 'Enter') { event.preventDefault(); option.click(); }
                else if (event.key === 'Escape') { list.hidden = true; input.focus(); }
            });
        });

        document.addEventListener('click', function (event) {
            if (!combobox.contains(event.target)) {
                list.hidden = true;
                input.setAttribute('aria-expanded', 'false');
            }
        });
    });
};

document.addEventListener('DOMContentLoaded', function () {
    window.initializeMemberComboboxes(document);
});
