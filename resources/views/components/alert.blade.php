{{-- resources/views/components/alert.blade.php --}}
{{-- A message in the page. The icon and the words carry the meaning, not only the colour. --}}
@props([
    'type' => 'info',
    'dismissible' => false,
])

@php
    $icons = ['info' => 'info', 'success' => 'success', 'warning' => 'warning', 'danger' => 'alert', 'primary' => 'info', 'secondary' => 'info'];
@endphp

<div
    role="{{ in_array($type, ['danger', 'warning']) ? 'alert' : 'status' }}"
    {{ $attributes->class(['alert', 'alert-'.$type, 'alert-dismissible fade show' => $dismissible]) }}
>
    <x-icon :name="$icons[$type] ?? 'info'" />
    <div class="alert-body">{{ $slot }}</div>
    @if ($dismissible)
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="{{ __('ui.close') }}"></button>
    @endif
</div>
