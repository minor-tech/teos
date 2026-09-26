{{-- resources/views/components/icon.blade.php --}}
{{--
    One icon from the TEOS sprite (public/icons.svg, Phosphor, built by `npm run icons`).
    Decorative by default: pair it with visible text. Pass :label for an icon that stands alone.
    fill: the filled weight (active navigation item).
--}}
@props([
    'name',
    'fill' => false,
    'size' => 20,
    'label' => null,
])

@php
    $aliases = ['home' => 'today'];
    $id = ($aliases[$name] ?? $name).($fill ? '-fill' : '');
    $version = once(fn () => @filemtime(public_path('icons.svg')) ?: 1);
@endphp

<svg {{ $attributes->merge(['class' => 'teos-icon', 'width' => $size, 'height' => $size]) }} @if ($label) role="img" aria-label="{{ $label }}" @else aria-hidden="true" @endif focusable="false"><use href="{{ asset('icons.svg') }}?v={{ $version }}#i-{{ $id }}"></use></svg>
