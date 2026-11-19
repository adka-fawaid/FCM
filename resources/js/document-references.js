document.addEventListener('DOMContentLoaded', function () {
    var parent = document.querySelector('[data-document-reference="nomor_rfc"]');
    var children = document.querySelectorAll('[data-reference-parent="nomor_rfc"]');

    if (!parent || !children.length) {
        return;
    }

    function filterOptions(select) {
        var availableCount = 0;
        var selectedOption = select.options[select.selectedIndex];

        Array.prototype.forEach.call(select.options, function (option, index) {
            if (index === 0) {
                return;
            }

            var matchesParent = parent.value !== '' && option.getAttribute('data-parent-cr') === parent.value;
            option.hidden = !matchesParent;
            option.disabled = !matchesParent;

            if (matchesParent) {
                availableCount += 1;
            }
        });

        if (selectedOption && selectedOption.disabled) {
            select.value = '';
        }

        select.disabled = parent.value === '' || availableCount === 0;
    }

    Array.prototype.forEach.call(children, filterOptions);
    parent.addEventListener('change', function () {
        Array.prototype.forEach.call(children, filterOptions);
    });
});
