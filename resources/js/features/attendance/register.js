// resources/js/features/attendance/register.js
// The register page: search a learner and tap to put them on the absent list, tap a chip to switch
// A → L → E, ✕ to take them off, and a live "42 present · 3 absent · 1 late" line. Saving is the shared safe
// form, so the list stays on screen with "Try again" if it fails. In the grid, a tap on a marked cell opens
// the "change the mark" sheet. Also: Print on the printable register.

import $ from 'jquery';

const ORDER = ['absent', 'late', 'excused'];

function initMarking() {
    const $form = $('form[data-teos-marking-form]');

    if (!$form.length) {
        return;
    }

    const $search = $form.find('#mark-search');
    const $results = $form.find('[data-teos-marking-results]');
    const $noMatch = $form.find('[data-teos-marking-nomatch]');
    const $chips = $form.find('[data-teos-marking-chips]');
    const $nobody = $form.find('[data-teos-marking-nobody]');
    const $summary = $form.find('[data-teos-marking-summary]');
    const statuses = $chips.data('statuses') || {};
    const template = $form.closest('.teos-marking').find('template[data-teos-marking-chip-template]')[0];

    // With JavaScript the chips are the list: the plain checkboxes go, and the results show only while typing.
    $form.find('.teos-marking-nojs').remove();
    $results.addClass('is-enhanced').attr('hidden', true);

    const onList = (id) => $chips.find('[data-teos-marking-chip="' + id + '"]').length > 0;

    const updateSummary = () => {
        const total = Number($summary.data('total'));
        const counts = { absent: 0, late: 0, excused: 0 };

        $chips.find('[data-teos-marking-value]').each(function () {
            counts[this.value] = (counts[this.value] || 0) + 1;
        });

        const present = total - counts.absent - counts.late - counts.excused;
        $summary.text(
            String($summary.data('template'))
                .replace(':present', present)
                .replace(':absent', counts.absent)
                .replace(':late', counts.late)
                .replace(':excused', counts.excused),
        );
        $nobody.prop('hidden', $chips.children().length > 0);
    };

    const setStatus = ($chip, status) => {
        const [letter, label] = statuses[status];
        $chip.removeClass('is-absent is-late is-excused').addClass('is-' + status);
        $chip.find('[data-teos-marking-value]').val(status);
        $chip.find('[data-teos-marking-letter]').text(letter);
        $chip.find('[data-teos-marking-status]').text(': ' + label);
    };

    const add = ($option) => {
        const id = String($option.data('teosMarkingLearner'));

        if (!onList(id)) {
            const $chip = $(template.content.firstElementChild.cloneNode(true));
            $chip.attr('data-teos-marking-chip', id);
            $chip.find('[data-teos-marking-value]').attr('name', 'marks[' + id + ']');
            $chip.find('[data-teos-marking-name]').text($option.data('name'));
            $chip.find('[data-teos-marking-remove]').attr('aria-label', $chip.find('[data-teos-marking-remove]').attr('aria-label') + $option.data('name'));
            setStatus($chip, 'absent');
            $chips.append($chip);
        }

        $search.val('').trigger('input').trigger('focus');
        updateSummary();
    };

    $search.on('input', () => {
        const query = $search.val().trim().toLowerCase();
        let shown = 0;

        $results.children().each(function () {
            const $option = $(this);
            const match = query !== '' && !onList(String($option.data('teosMarkingLearner'))) && query.split(/\s+/).every((word) => String($option.data('search')).includes(word));
            $option.prop('hidden', !match);
            shown += match ? 1 : 0;
        });

        $results.prop('hidden', shown === 0);
        $search.attr('aria-expanded', shown > 0 ? 'true' : 'false');
        $noMatch.prop('hidden', query === '' || shown > 0).text(String($search.data('noMatch')).replace(':q', query));
    });

    // Enter picks the first match; arrow down moves into the list.
    $search.on('keydown', (event) => {
        const $first = $results.children(':not([hidden])').first();

        if (event.key === 'Enter') {
            event.preventDefault();

            if ($first.length) {
                add($first);
            }
        }

        if (event.key === 'ArrowDown' && $first.length) {
            event.preventDefault();
            $first.trigger('focus');
        }
    });

    $results.on('click', '[data-teos-marking-learner]', function () {
        add($(this));
    });

    $results.on('keydown', '[data-teos-marking-learner]', function (event) {
        const $option = $(this);

        if (event.key === 'Enter' || event.key === ' ') {
            event.preventDefault();
            add($option);
        } else if (event.key === 'ArrowDown') {
            event.preventDefault();
            $option.nextAll(':not([hidden])').first().trigger('focus');
        } else if (event.key === 'ArrowUp') {
            event.preventDefault();
            const $previous = $option.prevAll(':not([hidden])').first();
            ($previous.length ? $previous : $search).trigger('focus');
        }
    });

    $chips.on('click', '[data-teos-marking-cycle]', function () {
        const $chip = $(this).closest('[data-teos-marking-chip]');
        const current = $chip.find('[data-teos-marking-value]').val();
        setStatus($chip, ORDER[(ORDER.indexOf(current) + 1) % ORDER.length]);
        updateSummary();
    });

    $chips.on('click', '[data-teos-marking-remove]', function () {
        $(this).closest('[data-teos-marking-chip]').remove();
        updateSummary();
        $search.trigger('focus');
    });

    updateSummary();
}

function initCells() {
    const sheet = document.getElementById('teos-cell-sheet');

    if (!sheet || typeof sheet.showModal !== 'function') {
        return;
    }

    $(document).on('click', '[data-teos-cell]', function () {
        const $cell = $(this);
        const $form = $(sheet).find('form[data-teos-cell-form]');

        $form.find('[data-teos-cell-date]').val($cell.data('date'));
        $form.find('[data-teos-cell-learner]').val($cell.data('learner'));
        $form.find('[data-teos-cell-name]').text($cell.data('name'));
        $form.find('[data-teos-cell-day]').text($cell.data('day'));
        $form.find('input[name="status"][value="' + $cell.data('status') + '"]').prop('checked', true);
        $form.find('[data-teos-form-status]').empty();

        sheet.showModal();
    });
}

// Open the grid with today's column in view, just right of the sticky S/N and NAME columns.
function showToday() {
    document.querySelectorAll('.teos-book-scroll').forEach((scroll) => {
        const today = scroll.querySelector('thead .is-today');
        const name = scroll.querySelector('thead .teos-book-name');

        if (today && name) {
            scroll.scrollLeft = Math.max(0, today.offsetLeft - (name.offsetLeft + name.offsetWidth) - 8);
        }
    });
}

export function initRegister() {
    $(document).on('click', '[data-teos-print]', () => window.print());

    // Pick a value: go to it straight away (filters on other pages use this too).
    $(document).on('change', '[data-teos-submit-on-change]', function () {
        this.form.submit();
    });

    initMarking();
    initCells();
    showToday();
}
