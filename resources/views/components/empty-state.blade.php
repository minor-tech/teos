{{-- resources/views/components/empty-state.blade.php --}}
{{-- Nothing here yet: say what's missing and offer the next step (the slot). --}}
@props([
    'title',
    'text' => null,
    'icon' => 'layers',
])

<div {{ $attributes->class(['teos-empty-state']) }}>
    <span class="teos-empty-state-icon"><x-icon :name="$icon" :size="28" /></span>
    <p class="teos-empty-state-title">{{ $title }}</p>
    @if ($text)
        <p class="teos-empty-state-text">{{ $text }}</p>
    @endif
    {{ $slot }}
</div>
