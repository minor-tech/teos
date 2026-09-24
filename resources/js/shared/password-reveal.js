// resources/js/shared/password-reveal.js
// Show/Hide button for password fields (<x-input ... revealable />).

import $ from 'jquery';

export function initPasswordReveal() {
    $(document).on('click', '[data-teos-reveal]', function () {
        const $button = $(this);
        const $input = $('#' + $button.data('teosReveal'));
        const reveal = $input.attr('type') === 'password';

        $input.attr('type', reveal ? 'text' : 'password');
        $button.text(reveal ? $button.data('labelHide') : $button.data('labelShow'));
        $button.attr('aria-pressed', reveal ? 'true' : 'false');
    });
}
