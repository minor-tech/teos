// resources/js/features/scans/upload.js
// The scan photo form: photos are shrunk in the browser (a 4 MB phone photo becomes ~300 KB),
// shown as numbered pages, then uploaded with a progress bar. If the connection drops, the photos
// stay on screen with a "Try again" button. Without JavaScript the form still posts normally.

import $ from 'jquery';

const TIMEOUT_MS = 120000;

export function initScanUpload() {
    const $form = $('form[data-teos-scan-form]');

    if (!$form.length) {
        return;
    }

    const pages = [];
    const maxPages = Number($form.data('maxPages')) || 10;
    const maxSide = Number($form.data('maxSide')) || 1600;
    const $pages = $form.find('[data-teos-scan-pages]');

    // The "choose" input posts photos[] without JavaScript; with it, photos go through the list instead.
    $form.find('[data-teos-scan-input]').removeAttr('name');

    $form.on('change', '[data-teos-scan-input]', async function () {
        const files = Array.from(this.files || []);
        this.value = '';

        for (const file of files) {
            if (pages.length >= maxPages) {
                showMessage($form, 'danger', $form.data('msgTooMany'));
                break;
            }

            pages.push(await shrink(file, maxSide));
        }

        renderPages($form, $pages, pages);
    });

    $pages.on('click', '[data-teos-scan-remove]', function () {
        const index = Number($(this).data('teosScanRemove'));
        URL.revokeObjectURL(pages[index].url);
        pages.splice(index, 1);
        renderPages($form, $pages, pages);
    });

    $form.on('submit', (event) => {
        event.preventDefault();
        upload($form, pages);
    });

    $form.on('click', '[data-teos-scan-retry]', () => upload($form, pages));
}

// Shrinks a photo to maxSide pixels (longest side) as JPEG, turned upright. Falls back to the original.
async function shrink(file, maxSide) {
    try {
        const bitmap = await createImageBitmap(file, { imageOrientation: 'from-image' });
        const scale = Math.min(1, maxSide / Math.max(bitmap.width, bitmap.height));
        const canvas = document.createElement('canvas');
        canvas.width = Math.round(bitmap.width * scale);
        canvas.height = Math.round(bitmap.height * scale);
        canvas.getContext('2d').drawImage(bitmap, 0, 0, canvas.width, canvas.height);
        bitmap.close();

        const blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/jpeg', 0.8));

        if (blob) {
            return { blob, name: 'page.jpg', url: URL.createObjectURL(blob) };
        }
    } catch {
        // Old browser or unusual format: send the photo as it is; the server shrinks it.
    }

    return { blob: file, name: file.name, url: URL.createObjectURL(file) };
}

function renderPages($form, $pages, pages) {
    $pages.empty();

    pages.forEach((page, index) => {
        const $item = $('<figure class="teos-scan-page"></figure>');
        $item.append($('<img alt="">').attr('src', page.url));
        $item.append($('<figcaption class="small"></figcaption>').text($form.data('msgPage') + ' ' + (index + 1)));
        $item.append(
            $('<button type="button" class="btn btn-link btn-sm p-0"></button>')
                .attr('data-teos-scan-remove', index)
                .text($form.data('msgRemove')),
        );
        $pages.append($item);
    });
}

function upload($form, pages) {
    if ($form.data('teosUploading')) {
        return;
    }

    if (!pages.length) {
        showMessage($form, 'danger', $form.data('msgNone'));

        return;
    }

    const data = new FormData();
    $form.find('input[type="hidden"], input[type="date"], select').each(function () {
        if (this.name) {
            data.append(this.name, this.value);
        }
    });
    pages.forEach((page, index) => data.append('photos[]', page.blob, `page-${index + 1}-${page.name}`));

    const $progress = $form.find('[data-teos-scan-progress]');
    const $bar = $progress.find('.progress-bar');
    const $button = $form.find('button[type="submit"]');

    $form.data('teosUploading', true);
    $button.prop('disabled', true);
    $progress.removeClass('d-none');
    $bar.css('width', '0%');
    showMessage($form, 'info', $form.data('msgUploading'));
    $form.find('.is-invalid').removeClass('is-invalid');
    $form.find('[data-teos-error-for]').text('');

    $.ajax({
        url: $form.attr('action'),
        method: 'POST',
        data,
        processData: false,
        contentType: false,
        timeout: TIMEOUT_MS,
        headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        xhr: () => {
            const xhr = new window.XMLHttpRequest();
            xhr.upload.addEventListener('progress', (event) => {
                if (event.lengthComputable) {
                    $bar.css('width', Math.round((event.loaded / event.total) * 100) + '%');
                }
            });

            return xhr;
        },
    })
        .done((response) => {
            if (response && response.redirect) {
                window.location.assign(response.redirect);
            }
        })
        .fail((xhr) => {
            $form.data('teosUploading', false);
            $button.prop('disabled', false);
            $progress.addClass('d-none');

            if (xhr.status === 422 && xhr.responseJSON && xhr.responseJSON.errors) {
                const errors = xhr.responseJSON.errors;
                const first = Object.keys(errors)[0];
                $.each(errors, (key, messages) => {
                    const field = key.split('.')[0];
                    $form.find('[name="' + field + '"]').addClass('is-invalid');
                    $form.find('[data-teos-error-for="' + field + '"]').text(messages[0]);
                });
                showMessage($form, 'danger', errors[first][0]);

                return;
            }

            if ((xhr.status === 401 || xhr.status === 403) && xhr.responseJSON && xhr.responseJSON.redirect) {
                window.location.assign(xhr.responseJSON.redirect);

                return;
            }

            const message = xhr.status === 429 ? $form.data('msgTooManyTries') : xhr.status === 0 ? $form.data('msgNetwork') : $form.data('msgServer');
            const $alert = showMessage($form, 'danger', message);
            $alert.append($('<button type="button" class="btn btn-danger btn-sm d-block mt-2" data-teos-scan-retry></button>').text($form.data('msgRetry')));
        });
}

function showMessage($form, type, message) {
    const $status = $form.find('[data-teos-scan-status]');
    const $alert = $('<div class="alert mb-3"></div>').addClass('alert-' + type).attr('role', type === 'danger' ? 'alert' : 'status').text(message);
    $status.empty().append($alert);

    return $alert;
}
