// resources/js/shared/safe-form.js
// Saves <x-safe-form> forms in the background so nothing the teacher typed is lost.
//
// Server contract:
//   200 JSON {message, redirect}  -> go to redirect, or show message
//   422 JSON {message, errors}    -> show errors next to fields
//   419 (page expired)            -> fetch a fresh CSRF token and retry once
//   401/403 JSON {message, redirect}  -> go to redirect (signed out, deactivated, must change password)
//   no connection / timeout / 5xx / 429 -> keep inputs, show message + retry button

import $ from 'jquery';
import { icon } from './icons';
import { toast } from './toast';

const TIMEOUT_MS = 30000;

export function initSafeForms() {
    $(document).on('submit', 'form[data-teos-safe-form]', function (event) {
        event.preventDefault();
        submitSafeForm($(this), false);
    });

    $(document).on('click', '[data-teos-retry]', function () {
        submitSafeForm($(this).closest('form[data-teos-safe-form]'), false);
    });
}

function submitSafeForm($form, isTokenRetry) {
    if ($form.data('teosSaving')) {
        return;
    }

    setSaving($form, true);
    clearErrors($form);

    $.ajax({
        url: $form.attr('action'),
        method: 'POST',
        data: new FormData($form[0]),
        processData: false,
        contentType: false,
        timeout: TIMEOUT_MS,
        headers: {
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
        },
    })
        .done((response) => {
            setSaving($form, false);
            onSaved($form, response || {});
        })
        .fail((xhr) => {
            setSaving($form, false);

            if (xhr.status === 419 && !isTokenRetry) {
                refreshCsrfToken($form)
                    .done(() => submitSafeForm($form, true))
                    .fail(() => showFailure($form, $form.data('msgNetwork')));

                return;
            }

            onFailed($form, xhr);
        });
}

function onSaved($form, response) {
    if (response.redirect) {
        window.location.assign(response.redirect);

        return;
    }

    if ($form.is('[data-reset-on-success]')) {
        $form[0].reset();
    }

    // A short toast: the teacher can keep going. Screen readers hear it through the live region.
    $form.find('[data-teos-form-status]').empty();
    toast(response.message || $form.data('msgSaved'));
}

function onFailed($form, xhr) {
    // Signed out, deactivated or must change password: the server says where to go.
    if ((xhr.status === 401 || xhr.status === 403) && xhr.responseJSON && xhr.responseJSON.redirect) {
        window.location.assign(xhr.responseJSON.redirect);

        return;
    }

    if (xhr.status === 422) {
        showFieldErrors($form, (xhr.responseJSON && xhr.responseJSON.errors) || {});
        showStatus($form, 'danger', $form.data('msgInvalid'));

        return;
    }

    if (xhr.status === 419) {
        showFailure($form, $form.data('msgExpired'));

        return;
    }

    if (xhr.status === 429) {
        showFailure($form, $form.data('msgTooMany'));

        return;
    }

    // status 0 = no connection or timeout; 5xx = server problem
    showFailure($form, xhr.status === 0 ? $form.data('msgNetwork') : $form.data('msgServer'));
}

// The session expired: load the current page again to get a fresh token,
// without leaving the page, so the typed values stay on screen.
function refreshCsrfToken($form) {
    return $.ajax({ url: window.location.href, method: 'GET', timeout: TIMEOUT_MS, dataType: 'html' }).then((html) => {
        const meta = new DOMParser().parseFromString(html, 'text/html').querySelector('meta[name="csrf-token"]');
        const token = meta ? meta.getAttribute('content') : null;

        if (!token) {
            return $.Deferred().reject().promise();
        }

        $('meta[name="csrf-token"]').attr('content', token);
        $('input[name="_token"]').val(token);

        return token;
    });
}

function setSaving($form, saving) {
    $form.data('teosSaving', saving);
    $form.attr('aria-busy', saving ? 'true' : 'false');

    // The form's own submit buttons (form.elements follows form="…": a button inside this form that submits
    // another one is left alone, and one outside that submits this one is included).
    $(Array.from($form[0].elements)).filter('button[type="submit"]').each(function () {
        const $button = $(this);

        if (saving) {
            $button.data('teosLabel', $button.html());
            $button.prop('disabled', true).empty()
                .append($('<span class="spinner-border spinner-border-sm" aria-hidden="true"></span>'))
                .append(document.createTextNode($form.data('msgSaving')));
        } else if ($button.data('teosLabel') !== undefined) {
            $button.prop('disabled', false).html($button.data('teosLabel'));
        }
    });
}

const STATUS_ICONS = { success: 'success', danger: 'alert', warning: 'warning', info: 'info' };

function showStatus($form, type, message) {
    const $status = $form.find('[data-teos-form-status]').first();
    const $body = $('<div class="alert-body"></div>').append($('<span></span>').text(message));
    const $alert = $('<div class="alert"></div>')
        .addClass('alert-' + type)
        .attr('role', type === 'danger' ? 'alert' : 'status')
        .append(icon(STATUS_ICONS[type] || 'info', 20))
        .append($body);

    $status.empty().append($alert);
    scrollIntoView($status[0]);

    return $body;
}

// Failed save: the message, and a retry button. Nothing typed has been touched.
function showFailure($form, message) {
    const $body = showStatus($form, 'danger', message);
    const $retry = $('<button type="button" class="btn btn-danger btn-sm" data-teos-retry></button>')
        .append(icon('retry', 18))
        .append(document.createTextNode($form.data('msgRetry')));

    $body.append($retry);
}

function clearErrors($form) {
    $form.find('[data-teos-form-status]').empty();
    $form.find('.is-invalid').removeClass('is-invalid');
    $form.find('[data-teos-error-for]').text('');
}

// Laravel error keys use dots ("learners.0.name"); input names use brackets ("learners[0][name]").
function fieldNameFromKey(key) {
    const parts = key.split('.');

    return parts[0] + parts.slice(1).map((part) => '[' + part + ']').join('');
}

function showFieldErrors($form, errors) {
    let $first = null;

    $.each(errors, (key, messages) => {
        const name = fieldNameFromKey(key);
        const $field = $form.find('[name="' + name + '"], [name="' + name + '[]"]');
        const message = Array.isArray(messages) ? messages[0] : messages;

        $field.addClass('is-invalid');
        $form.find('[data-teos-error-for="' + key + '"]').text(message);

        if (!$first && $field.length) {
            $first = $field.first();
        }
    });

    if ($first) {
        $first.trigger('focus');
    }
}

function scrollIntoView(element) {
    if (element && element.scrollIntoView) {
        element.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
    }
}
