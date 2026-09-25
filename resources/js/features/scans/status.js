// resources/js/features/scans/status.js
// While a scan is being read, check every few seconds and reload the page once it's done.
// Stops after 10 minutes; the teacher can reload by hand, and the scan is kept either way.

import $ from 'jquery';

const EVERY_MS = 4000;
const GIVE_UP_AFTER_MS = 10 * 60 * 1000;

export function initScanStatus() {
    const $poll = $('[data-teos-scan-poll]');

    if (!$poll.length) {
        return;
    }

    const url = $poll.data('teosScanPoll');
    const started = Date.now();

    const check = () => {
        $.ajax({ url, method: 'GET', dataType: 'json', timeout: 15000, headers: { Accept: 'application/json' } })
            .done((response) => {
                if (response && response.in_progress === false) {
                    window.location.reload();

                    return;
                }

                schedule();
            })
            // A dropped connection: just try again at the next tick.
            .fail(schedule);
    };

    const schedule = () => {
        if (Date.now() - started < GIVE_UP_AFTER_MS) {
            window.setTimeout(check, EVERY_MS);
        }
    };

    schedule();
}
