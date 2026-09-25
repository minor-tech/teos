{{-- resources/views/components/checkbox.blade.php --}}
@props([
    'name',
    'label' => null,
    'value' => '1',
    'checked' => false,
    'id' => null,
])

@php
    $key = rtrim(str_replace(['[', ']'], ['.', ''], $name), '.');
    $id = $id ?? 'field-'.str_replace('.', '-', $key);
    $message = $errors->first($key);
@endphp

<div class="mb-3">
    <div class="form-check">
        <input
            type="checkbox"
            name="{{ $name }}"
            id="{{ $id }}"
            value="{{ $value }}"
            @checked((string) old($key, $checked ? $value : null) === (string) $value)
            {{ $attributes->class(['form-check-input', 'is-invalid' => $message]) }}
        >
        <label for="{{ $id }}" class="form-check-label">@if ($slot->isNotEmpty()){{ $slot }}@else{{ $label }}@endif</label>
    </div>
    <x-field-error :for="$key" :message="$message" class="d-block" />
</div>
