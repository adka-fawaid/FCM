document.addEventListener('DOMContentLoaded', function () {
    var modal = document.querySelector('[data-confirm-modal]');
    if (!modal) return;

    var panel = modal.querySelector('[role="dialog"]');
    var title = modal.querySelector('[data-confirm-modal-title]');
    var message = modal.querySelector('[data-confirm-modal-message]');
    var cancel = modal.querySelector('[data-confirm-cancel]');
    var accept = modal.querySelector('[data-confirm-accept]');
    var pendingForm = null;
    var previousFocus = null;

    function closeModal() {
        modal.hidden = true;
        document.body.classList.remove('has-confirm-modal');
        pendingForm = null;
        if (previousFocus && typeof previousFocus.focus === 'function') previousFocus.focus();
    }

    document.addEventListener('submit', function (event) {
        var form = event.target;
        if (!form.matches('form[data-confirm-title]')) return;

        event.preventDefault();
        pendingForm = form;
        previousFocus = document.activeElement;
        title.textContent = form.getAttribute('data-confirm-title') || 'Konfirmasi tindakan';
        message.textContent = form.getAttribute('data-confirm-message') || 'Apakah Anda yakin ingin melanjutkan?';
        accept.textContent = form.getAttribute('data-confirm-action') || 'Konfirmasi';
        modal.hidden = false;
        document.body.classList.add('has-confirm-modal');
        cancel.focus();
    });

    cancel.addEventListener('click', closeModal);
    modal.addEventListener('click', function (event) {
        if (event.target === modal) closeModal();
    });
    accept.addEventListener('click', function () {
        if (!pendingForm) return;
        var form = pendingForm;
        pendingForm = null;
        modal.hidden = true;
        document.body.classList.remove('has-confirm-modal');
        HTMLFormElement.prototype.submit.call(form);
    });

    document.addEventListener('keydown', function (event) {
        if (modal.hidden) return;
        if (event.key === 'Escape') {
            event.preventDefault();
            closeModal();
        } else if (event.key === 'Tab') {
            var controls = [cancel, accept];
            if (event.shiftKey && document.activeElement === controls[0]) {
                event.preventDefault();
                controls[1].focus();
            } else if (!event.shiftKey && document.activeElement === controls[1]) {
                event.preventDefault();
                controls[0].focus();
            }
        }
    });
});
