// resources/js/features/lesson-notes/editor.js
// A simple rich-text editor for lesson notes: bold, italic, heading and lists on a contenteditable area. Without
// JavaScript the plain text box (the HTML) is used. The area's HTML is copied into the text box before every save;
// the server keeps only the allowed formatting.

import $ from 'jquery';

export function initLessonNoteEditor() {
    $('[data-teos-editor]').each((_, element) => {
        const $editor = $(element);
        const $area = $editor.find('[data-teos-editor-area]');
        const $source = $editor.find('[data-teos-editor-source]');
        const $toolbar = $editor.find('[data-teos-editor-toolbar]');

        $area.prop('hidden', false);
        $toolbar.prop('hidden', false);
        $source.prop('hidden', true);

        const sync = () => $source.val($area.html());

        $toolbar.on('click', '[data-command]', (event) => {
            event.preventDefault();
            const command = $(event.currentTarget).data('command');
            $area.trigger('focus');

            if (command === 'heading') {
                document.execCommand('formatBlock', false, 'h2');
            } else {
                document.execCommand(command, false);
            }

            sync();
        });

        $area.on('input blur', sync);
        // Runs before the safe form (delegated on the document) reads the fields.
        $editor.closest('form').on('submit', sync);
    });
}
