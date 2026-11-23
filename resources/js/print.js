document.addEventListener('DOMContentLoaded', function () {
    var printButton = document.querySelector('[data-print-button]');

    if (printButton) {
        printButton.addEventListener('click', function () {
            window.print();
        });
    }
});
