{{-- resources/views/components/alert.blade.php --}}
@props([
    'type' => 'info',
    'dismissible' => false,
])

<div
    role="{{ in_array($type, ['danger', 'warning']) ? 'alert' : 'status' }}"
    {{ $attributes->class(['alert', 'alert-'.$type, 'alert-dismissible fade show' => $dismissible]) }}
>
    {{ $slot }}
    @if ($dismissible)
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="{{ __('ui.close') }}"></button>
    @endif
</div>
