{{-- resources/views/components/loading.blade.php --}}
@props(['label' => null])

<div {{ $attributes->class(['teos-loading']) }} role="status">
    <span class="spinner-border spinner-border-sm" aria-hidden="true"></span>
    <span>{{ $label ?? __('ui.loading') }}</span>
</div>
