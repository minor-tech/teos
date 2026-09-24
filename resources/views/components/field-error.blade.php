{{-- resources/views/components/field-error.blade.php --}}
{{-- Always rendered so the safe-form script can fill it after a failed save. --}}
@props(['for', 'message' => null])

<div {{ $attributes->class(['invalid-feedback']) }} data-teos-error-for="{{ $for }}">{{ $message }}</div>
