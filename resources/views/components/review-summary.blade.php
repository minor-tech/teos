{{-- resources/views/components/review-summary.blade.php --}}
{{--
    The top of every "check before saving" screen: how many rows were read, how many need a look, how many will
    be saved, and a key to the colours. This is where a teacher decides whether to trust what TEOS read, so the
    numbers come first and the colour key always has words.
    <x-review-summary :rows="$rows" :source="__('scans.source.photo')" />
--}}
@props([
    'rows',
    'source' => null,
])

@php
    $rows = collect($rows);
    $skipped = $rows->filter(fn ($row) => filled($row['skip'] ?? null))->count();
    $read = $rows->count() - $skipped;
    $problems = $rows->filter(fn ($row) => ! filled($row['skip'] ?? null) && ($row['problems'] ?? []) !== [])->count();
    $doubtful = $rows->filter(fn ($row) => ! filled($row['skip'] ?? null) && ($row['problems'] ?? []) === [] && ($row['doubtful'] ?? []) !== [])->count();
@endphp

<section {{ $attributes->class(['teos-review-top']) }} aria-label="{{ __('ui.review.summary') }}">
    <div class="teos-review-summary">
        <div class="teos-review-stat">
            <span class="teos-review-stat-value">{{ $read }}</span>
            <span class="teos-review-stat-label">{{ $source ?? __('ui.review.read') }}</span>
        </div>
        <div @class(['teos-review-stat', 'is-warning' => $doubtful + $problems > 0])>
            <span class="teos-review-stat-value">{{ $doubtful + $problems }}</span>
            <span class="teos-review-stat-label">{{ __('ui.review.to_check') }}</span>
        </div>
        <div class="teos-review-stat is-primary">
            <span class="teos-review-stat-value" data-teos-review-saving>{{ $read }}</span>
            <span class="teos-review-stat-label">{{ __('ui.review.will_save') }}</span>
        </div>
    </div>
    <p class="teos-review-legend">
        <span><i class="is-doubtful-key"></i>{{ __('ui.review.key_doubtful') }}</span>
        <span><i class="is-problem-key"></i>{{ __('ui.review.key_problem') }}</span>
        @if ($skipped > 0)
            <span><i></i>{{ trans_choice('ui.review.key_skipped', $skipped, ['count' => $skipped]) }}</span>
        @endif
    </p>
</section>
