// resources/js/shared/review-grid.js
// The shared review grid (<x-review-grid>): unticked rows fade out, the save button counts the
// ticked rows, and a highlighted "check this" cell stops being highlighted once the teacher edits it.

import $ from 'jquery';

export function initReviewGrids() {
    const $grids = $('[data-teos-review]');

    if (!$grids.length) {
        return;
    }

    $(document).on('change', '[data-teos-review-include]', function () {
        $(this).closest('[data-teos-review-row]').toggleClass('is-excluded', !this.checked);
        updateCounts();
    });

    $(document).on('input change', '[data-teos-review-input]', function () {
        $(this).removeClass('is-doubtful is-invalid');
    });

    // "Tick all" / "Untick all" helpers.
    $(document).on('click', '[data-teos-review-all]', function () {
        const on = $(this).data('teosReviewAll') === 'on';
        $('[data-teos-review-include]').prop('checked', on).trigger('change');
    });

    updateCounts();
}

function updateCounts() {
    const count = $('[data-teos-review-include]:checked').length;

    $('[data-teos-review-count]').each(function () {
        const $el = $(this);
        const template = count === 1 ? $el.data('one') : $el.data('many');

        if (template) {
            $el.text(String(template).replace(':count', count));
        }
    });

    $('[data-teos-review-submit]').prop('disabled', count === 0);

    // Grids without tick boxes save every row, so their count never changes.
    if ($('[data-teos-review-include]').length) {
        $('[data-teos-review-saving]').text(count);
    }
}
