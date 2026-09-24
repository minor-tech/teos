{{-- resources/views/components/textarea.blade.php --}}
@props([
    'name',
    'label',
    'value' => null,
    'help' => null,
    'error' => null,
    'rows' => 3,
    'id' => null,
])

@php
    $key = rtrim(str_replace(['[', ']'], ['.', ''], $name), '.');
    $id = $id ?? 'field-'.str_replace('.', '-', $key);
    $message = $error ?? $errors->first($key);
@endphp

<div class="mb-3">
    <label for="{{ $id }}" class="form-label">{{ $label }}</label>
    <textarea
        name="{{ $name }}"
        id="{{ $id }}"
        rows="{{ $rows }}"
        @if ($help) aria-describedby="{{ $id }}-help" @endif
        {{ $attributes->class(['form-control', 'is-invalid' => $message]) }}
    >{{ old($key, $value) }}</textarea>
    <x-field-error :for="$key" :message="$message" />
    @if ($help)
        <div id="{{ $id }}-help" class="form-text">{{ $help }}</div>
    @endif
</div>
