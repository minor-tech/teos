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

                // Opened by the server (no-JavaScript fallback): reopen it as a proper sheet.
                if (sheet.open) {
                    sheet.close();
                }

                sheet.showModal();
            }
        }

        const closer = event.target.closest('[data-teos-sheet-close]');

        if (closer) {
            const dialog = closer.closest('dialog');

            // A close link is the no-JavaScript fallback; with JavaScript just close the sheet.
            if (dialog && dialog.open) {
                event.preventDefault();
                dialog.close();
            }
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
