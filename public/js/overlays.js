/*
 * Feature 19: overlay windows (report, delete) and the three-dots menus.
 *
 * Each page has one <dialog> per kind of overlay, shared by every button that opens it.
 * A button says which dialog it opens (data-overlay), where the form goes (data-action),
 * what it is about (data-what) and a key that identifies the post or comment (data-key).
 */
(() => {
    function openOverlay(button) {
        const dialog = document.getElementById(button.dataset.overlay);
        const form = dialog.querySelector('form');
        const key = form.elements.overlay_key;

        // A different post or comment starts with an empty form.
        if (key.value !== button.dataset.key) {
            form.querySelectorAll('input[type="text"], textarea').forEach((field) => { field.value = ''; });
            form.querySelectorAll('.field-error').forEach((error) => error.remove());
        }

        key.value = button.dataset.key;
        form.action = button.dataset.action;
        dialog.querySelectorAll('[data-overlay-what]').forEach((label) => { label.textContent = button.dataset.what; });

        dialog.showModal();
    }

    document.addEventListener('click', (event) => {
        const opener = event.target.closest('[data-overlay]');

        // Clicking anywhere else, or choosing an option, closes an open three-dots menu.
        document.querySelectorAll('details.menu[open]').forEach((menu) => {
            if (opener || !menu.contains(event.target)) menu.open = false;
        });

        if (opener) {
            openOverlay(opener);
        } else if (event.target.closest('[data-overlay-close]')) {
            event.target.closest('dialog').close();
        }
    });

    // After a validation error the page reloads: open the same overlay again, with its messages.
    document.querySelectorAll('dialog[data-reopen]').forEach((dialog) => {
        const button = Array.from(document.querySelectorAll('[data-overlay]')).find(
            (candidate) => candidate.dataset.overlay === dialog.id && candidate.dataset.key === dialog.dataset.reopen
        );

        if (button) openOverlay(button);
    });
})();
