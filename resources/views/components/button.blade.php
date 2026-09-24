{{-- resources/views/components/button.blade.php --}}
@props([
    'variant' => 'primary',
    'size' => null,
    'type' => 'submit',
    'href' => null,
])

@php
    $classes = 'btn btn-'.$variant.($size ? ' btn-'.$size : '');
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</button>
@endif
