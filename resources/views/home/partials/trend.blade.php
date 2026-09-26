{{-- resources/views/home/partials/trend.blade.php --}}
{{-- A change against an earlier day: green when it's better, red when it's worse, grey when the same.
     $change (int), $better ('up' when more is better, 'down' when fewer is better), $text (e.g. "since yesterday"),
     $unit ('' or ' pts'). Only drawn when there is a real earlier value. --}}
@php
    $good = $change === 0 ? null : ($better === 'up' ? $change > 0 : $change < 0);
    $direction = $change > 0 ? 'up' : ($change < 0 ? 'down' : 'same');
@endphp
<span @class(['teos-trend', 'is-good' => $good === true, 'is-bad' => $good === false])>
    @if ($direction !== 'same')
        <x-icon :name="'trend-'.$direction" :size="12" />
    @endif
    <span class="visually-hidden">{{ __('today.trend.'.$direction) }}</span>
    <span>{{ $direction === 'same' ? __('today.trend.no_change') : abs($change).($unit ?? '') }}</span>
    <span class="teos-trend-since">{{ $text }}</span>
</span>
