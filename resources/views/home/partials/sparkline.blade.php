{{-- resources/views/home/partials/sparkline.blade.php --}}
{{-- A tiny line of the last few days ($points, oldest first; two or more), drawn inline as SVG: no chart
     library for a few dots. Decorative: the number and the trend chip beside it say the same in words. --}}
@php
    $low = min($points);
    $high = max($points);
    $span = max(1, $high - $low);
    $step = 100 / max(1, count($points) - 1);
    $coords = [];
    foreach (array_values($points) as $index => $point) {
        $coords[] = [round($index * $step, 2), round(24 - (($point - $low) / $span) * 20, 2)];
    }
    $last = end($coords);
@endphp
<svg class="teos-sparkline" viewBox="-3 0 106 28" preserveAspectRatio="none" aria-hidden="true" focusable="false">
    <polyline points="{{ collect($coords)->map(fn ($xy) => $xy[0].','.$xy[1])->implode(' ') }}" />
    <circle cx="{{ $last[0] }}" cy="{{ $last[1] }}" r="2.5" />
</svg>
