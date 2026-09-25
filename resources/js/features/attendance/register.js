// resources/js/features/attendance/register.js
// The register: live P/A/L/E counts, "Everyone present", the day picker, and the Print button.
// Saving is the shared safe form (marks stay on screen with "Try again" if it fails).

import $ from 'jquery';

export function initRegister() {
    // Pick a day: go to it straight away.
    $(document).on('change', '[data-teos-submit-on-change]', function () {
        this.form.submit();
    });

    $(document).on('click', '[data-teos-print]', () => window.print());

    const $register = $('form[data-teos-register]');

    if (!$register.length) {
        return;
    }

    const updateCounts = () => {
        $register.find('[data-teos-register-count]').each(function () {
            const status = $(this).data('teosRegisterCount');
            $(this).text($register.find('input[type="radio"][value="' + status + '"]:checked').length);
        });
    };

    $register.on('change', 'input[type="radio"]', updateCounts);

    $register.on('click', '[data-teos-register-all-present]', () => {
        $register.find('input[type="radio"][value="present"]').prop('checked', true);
        updateCounts();
    });

    updateCounts();
}
