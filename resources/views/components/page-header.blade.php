{{-- resources/views/components/page-header.blade.php --}}
{{--
    The top of every page: an optional back link, the title, one line of context and the page's actions.
    <x-page-header :title="..." :back="route(...)" :back-label="..." :subtitle="...">
        <x-slot:actions>...</x-slot:actions>
    </x-page-header>
--}}
@props([
    'title',
    'back' => null,
    'backLabel' => null,
    'subtitle' => null,
    'description' => null,
    // true: the actions are secondary (the page's main action is elsewhere), so on phones they sit
    // side by side and small instead of stacking full width.
    'compactActions' => false,
])

<header {{ $attributes->class(['teos-page-header']) }}>
    @if ($back)
        {{-- Older strings start with an arrow; the icon replaces it. --}}
        <a href="{{ $back }}" class="teos-back"><x-icon name="back" :size="18" />{{ preg_replace('/^[←‹]\s*/u', '', $backLabel ?? __('ui.back')) }}</a>
    @endif
    <div class="teos-page-header-row">
        <div class="min-w-0">
            <h1 class="teos-page-title">{{ $title }}</h1>
            @if ($subtitle ?? $description)
                <p class="teos-page-subtitle">{{ $subtitle ?? $description }}</p>
            @endif
            {{ $slot }}
        </div>
        @isset($actions)
            <div @class(['teos-actions', 'teos-actions-compact' => $compactActions])>{{ $actions }}</div>
        @endisset
    </div>
</header>
