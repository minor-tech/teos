{{-- resources/views/components/input.blade.php --}}
@props([
    'name',
    'label',
    'type' => 'text',
    'value' => null,
    'help' => null,
    'error' => null,
    'id' => null,
    'revealable' => false,
])

@php
    $key = rtrim(str_replace(['[', ']'], ['.', ''], $name), '.');
    $id = $id ?? 'field-'.str_replace('.', '-', $key);
    $message = $error ?? $errors->first($key);
@endphp

<div class="mb-3">
    <label for="{{ $id }}" class="form-label">{{ $label }}</label>
    @if ($revealable)<div class="input-group">@endif
    <input
        type="{{ $type }}"
        name="{{ $name }}"
        id="{{ $id }}"
        @if ($type !== 'password') value="{{ old($key, $value) }}" @endif
        @if ($help) aria-describedby="{{ $id }}-help" @endif
        {{ $attributes->class(['form-control', 'is-invalid' => $message]) }}
    >
    @if ($revealable)
        {{-- A password field with a Show/Hide button instead of typing it twice. --}}
        <button
            type="button"
            class="btn btn-outline-secondary"
            data-teos-reveal="{{ $id }}"
            data-label-show="{{ __('ui.show') }}"
            data-label-hide="{{ __('ui.hide') }}"
            aria-controls="{{ $id }}"
            aria-pressed="false"
        >{{ __('ui.show') }}</button>
        </div>
    @endif
    <x-field-error :for="$key" :message="$message" />
    @if ($help)
        <div id="{{ $id }}-help" class="form-text">{{ $help }}</div>
    @endif
</div>
