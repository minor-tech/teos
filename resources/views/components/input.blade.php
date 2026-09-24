{{-- resources/views/components/input.blade.php --}}
@props([
    'name',
    'label',
    'type' => 'text',
    'value' => null,
    'help' => null,
    'error' => null,
    'id' => null,
])

@php
    $key = rtrim(str_replace(['[', ']'], ['.', ''], $name), '.');
    $id = $id ?? 'field-'.str_replace('.', '-', $key);
    $message = $error ?? $errors->first($key);
@endphp

<div class="mb-3">
    <label for="{{ $id }}" class="form-label">{{ $label }}</label>
    <input
        type="{{ $type }}"
        name="{{ $name }}"
        id="{{ $id }}"
        @if ($type !== 'password') value="{{ old($key, $value) }}" @endif
        @if ($help) aria-describedby="{{ $id }}-help" @endif
        {{ $attributes->class(['form-control', 'is-invalid' => $message]) }}
    >
    <x-field-error :for="$key" :message="$message" />
    @if ($help)
        <div id="{{ $id }}-help" class="form-text">{{ $help }}</div>
    @endif
</div>
