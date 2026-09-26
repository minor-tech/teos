// resources/js/shared/menus.js
// The account menu (<details data-teos-menu>) closes on a tap outside or Escape.
// Sheets (<dialog class="teos-sheet">) open from any [data-teos-sheet-open="id"] link, which still
// goes to its page when JavaScript or <dialog> isn't available; they close on the X, a tap on the
// backdrop, or Escape.

export function initMenus() {
    document.addEventListener('click', (event) => {
        document.querySelectorAll('details[data-teos-menu][open]').forEach((menu) => {
            if (!menu.contains(event.target)) {
                menu.removeAttribute('open');
            }
        });

        const opener = event.target.closest('[data-teos-sheet-open]');

        if (opener) {
            const sheet = document.getElementById(opener.getAttribute('data-teos-sheet-open'));

            if (sheet && typeof sheet.showModal === 'function') {
                event.preventDefault();
                sheet.showModal();
            }
        }

        if (event.target.closest('[data-teos-sheet-close]')) {
            event.target.closest('dialog')?.close();
        }

        // A tap on the backdrop lands on the <dialog> itself.
        if (event.target.matches('dialog.teos-sheet')) {
            event.target.close();
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            document.querySelectorAll('details[data-teos-menu][open]').forEach((menu) => {
                menu.removeAttribute('open');
                menu.querySelector('summary')?.focus();
            });
        }
    });
}
