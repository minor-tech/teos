// resources/js/features/assessments/marks.js
// The marks grid: Enter jumps to the next learner's box (like a spreadsheet), a mark above the
// maximum or not a number is shown straight away, and ticking "absent" empties the box.
// Saving is the shared safe form; the server checks everything again.

import $ from 'jquery';

export function initMarksGrid() {
    const $grid = $('form[data-teos-marks-grid]');

    if (!$grid.length) {
        return;
    }

    const outOf = Number($grid.data('outOf'));
    const $inputs = $grid.find('[data-teos-mark-input]');

    const check = (input) => {
        const value = input.value.trim().replace(',', '.');
        const bad = value !== '' && (Number.isNaN(Number(value)) || Number(value) < 0 || Number(value) > outOf);
        $(input).toggleClass('is-invalid', bad);
    };

    $inputs.on('input', function () {
        check(this);
    });

    $inputs.on('keydown', function (event) {
        if (event.key !== 'Enter') {
            return;
        }

        event.preventDefault();
        const next = $inputs.get($inputs.index(this) + 1);

        if (next) {
            next.focus();
            next.select();
        } else {
            $grid.find('button[type="submit"]').trigger('focus');
        }
    });

    $grid.on('change', 'input[name="absent[]"]', function () {
        if (this.checked) {
            const input = $(this).closest('.teos-mark-row').find('[data-teos-mark-input]').val('').get(0);
            check(input);
        }
    });

    $inputs.each(function () {
        check(this);
    });
}
