{{-- resources/views/components/skeleton.blade.php --}}
@props(['lines' => 3])

<div {{ $attributes }} aria-hidden="true">
    @for ($i = 1; $i <= $lines; $i++)
        <span @class(['teos-skeleton', 'w-75' => $i === (int) $lines])></span>
    @endfor
</div>
