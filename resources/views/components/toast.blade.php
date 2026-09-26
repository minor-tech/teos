{{-- resources/views/components/toast.blade.php --}}
{{-- A small message card in the toast area. success/info leave on their own (resources/js/shared/toast.js); warning/danger stay until closed. --}}
@props(['type' => 'success'])

@php
    $icons = ['success' => 'success', 'info' => 'info', 'warning' => 'warning', 'danger' => 'alert'];
    $sticky = in_array($type, ['warning', 'danger'], true);
@endphp

<div
    {{ $attributes->class(['teos-toast', 'teos-toast-'.$type]) }}
    role="{{ $sticky ? 'alert' : 'status' }}"
    data-teos-toast
    @if ($sticky) data-teos-toast-sticky @endif
>
    <x-icon :name="$icons[$type] ?? 'info'" />
    <span class="teos-toast-text">{{ $slot }}</span>
    <button type="button" class="teos-toast-close" data-teos-toast-close aria-label="{{ __('ui.close') }}"><x-icon name="close" :size="16" /></button>
</div>
