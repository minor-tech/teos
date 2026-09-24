{{-- resources/views/components/select.blade.php --}}
@props([
    'name',
    'label',
    'options' => [],
    'selected' => null,
    'placeholder' => null,
    'help' => null,
    'error' => null,
    'id' => null,
])

@php
    $key = rtrim(str_replace(['[', ']'], ['.', ''], $name), '.');
    $id = $id ?? 'field-'.str_replace('.', '-', $key);
    $message = $error ?? $errors->first($key);
    $current = (string) old($key, $selected);
@endphp

<div class="mb-3">
    <label for="{{ $id }}" class="form-label">{{ $label }}</label>
    <select
        name="{{ $name }}"
        id="{{ $id }}"
        @if ($help) aria-describedby="{{ $id }}-help" @endif
        {{ $attributes->class(['form-select', 'is-invalid' => $message]) }}
    >
        @if ($placeholder)
            <option value="">{{ $placeholder }}</option>
        @endif
        @foreach ($options as $optionValue => $optionLabel)
            <option value="{{ $optionValue }}" @selected($current === (string) $optionValue)>{{ $optionLabel }}</option>
        @endforeach
    </select>
    <x-field-error :for="$key" :message="$message" />
    @if ($help)
        <div id="{{ $id }}-help" class="form-text">{{ $help }}</div>
    @endif
</div>
