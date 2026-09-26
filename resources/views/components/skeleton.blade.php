{{-- resources/views/components/skeleton.blade.php --}}
{{-- Placeholder shapes while something loads. type: lines | rows (list rows) | card --}}
@props([
    'lines' => 3,
    'type' => 'lines',
])

<div {{ $attributes }} aria-hidden="true">
    @if ($type === 'rows')
        @for ($i = 1; $i <= $lines; $i++)
            <span class="teos-skeleton teos-skeleton-block"></span>
        @endfor
    @elseif ($type === 'card')
        <div class="teos-card">
            <span class="teos-skeleton teos-skeleton-title"></span>
            @for ($i = 1; $i <= $lines; $i++)
                <span @class(['teos-skeleton', 'w-75' => $i === (int) $lines])></span>
            @endfor
        </div>
    @else
        @for ($i = 1; $i <= $lines; $i++)
            <span @class(['teos-skeleton', 'w-75' => $i === (int) $lines])></span>
        @endfor
    @endif
</div>
