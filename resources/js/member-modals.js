document.addEventListener('DOMContentLoaded', function () {
    var addModal = document.querySelector('[data-member-add-modal]');
    var editModal = document.querySelector('[data-member-edit-modal]');
    var editForm = document.querySelector('[data-member-edit-form]');
    if (!addModal || !editModal || !editForm) return;

    function closeModals() {
        addModal.hidden = true;
        editModal.hidden = true;
        document.body.classList.remove('has-member-modal');
    }
    function openModal(modal) {
        modal.hidden = false;
        document.body.classList.add('has-member-modal');
        var focusable = modal.querySelector('select, input');
        if (focusable) focusable.focus();
    }

    document.querySelectorAll('[data-open-member-add]').forEach(function (button) {
        button.addEventListener('click', function () { openModal(addModal); });
    });
    document.querySelectorAll('[data-edit-member]').forEach(function (button) {
        button.addEventListener('click', function () {
            editForm.action = button.getAttribute('data-url');
            editForm.elements.nama.value = button.getAttribute('data-name') || '';
            editForm.elements.aktif.value = button.getAttribute('data-active') || '0';
            editForm.elements.role.value = button.getAttribute('data-role') || 'user';
            openModal(editModal);
        });
    });
    document.querySelectorAll('[data-close-member-modal]').forEach(function (button) {
        button.addEventListener('click', closeModals);
    });
    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') closeModals();
    });
});
