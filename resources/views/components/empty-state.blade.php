{{-- resources/views/components/empty-state.blade.php --}}
@props([
    'title',
    'text' => null,
])

<div {{ $attributes->class(['teos-empty-state']) }}>
    <p class="teos-empty-state-title">{{ $title }}</p>
    @if ($text)
        <p class="teos-empty-state-text">{{ $text }}</p>
    @endif
    {{ $slot }}
</div>
