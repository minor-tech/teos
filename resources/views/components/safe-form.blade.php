{{-- resources/views/components/safe-form.blade.php --}}
{{--
    Standard TEOS form: saves in the background so nothing typed is lost.
    On a connection or server failure it shows a message and a retry button.
    Without JavaScript it still works as a normal form.
    The controller replies with App\Http\Responses\FormSaved.
--}}
@props([
    'action',
    'method' => 'POST',
    'resetOnSuccess' => false,
])

@php
    $method = strtoupper($method);
@endphp

<form
    action="{{ $action }}"
    method="POST"
    data-teos-safe-form
    @if ($resetOnSuccess) data-reset-on-success @endif
    data-msg-saving="{{ __('ui.form.saving') }}"
    data-msg-retry="{{ __('ui.form.retry') }}"
    data-msg-network="{{ __('ui.form.network_error') }}"
    data-msg-server="{{ __('ui.form.server_error') }}"
    data-msg-expired="{{ __('ui.form.session_expired') }}"
    data-msg-too-many="{{ __('ui.form.too_many_attempts') }}"
    data-msg-invalid="{{ __('ui.form.invalid') }}"
    data-msg-saved="{{ __('ui.form.saved') }}"
    novalidate
    {{ $attributes }}
>
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif

    <div class="teos-form-status" data-teos-form-status aria-live="polite"></div>

    {{ $slot }}
</form>
