{{-- resources/views/components/icon.blade.php --}}
{{-- Small inline icons (no icon package). Decorative: always paired with a text label. --}}
@props(['name'])

@php
    $paths = [
        'home' => 'M3 10.5 12 3l9 7.5V20a1 1 0 0 1-1 1h-5v-6h-6v6H4a1 1 0 0 1-1-1z',
        'school' => 'M12 3 2 8l10 5 8-4v6h2V8zM6 12.2V16c0 1.7 2.7 3 6 3s6-1.3 6-3v-3.8l-6 3z',
        'claims' => 'M9 3h6l1 2h3a1 1 0 0 1 1 1v14a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V6a1 1 0 0 1 1-1h3zm-1 9 3 3 5-6-1.4-1.2L11 12.2 9.4 10.6z',
        'calendar' => 'M7 2h2v2h6V2h2v2h3a1 1 0 0 1 1 1v15a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V5a1 1 0 0 1 1-1h3zm-2 8v9h14v-9zm2 2h4v4H7z',
        'classes' => 'M4 4h16a1 1 0 0 1 1 1v10a1 1 0 0 1-1 1h-7v2h3v2H8v-2h3v-2H4a1 1 0 0 1-1-1V5a1 1 0 0 1 1-1zm1 2v8h14V6zm2 2h6v2H7z',
        'curriculum' => 'M4 3h7a3 3 0 0 1 1 .2A3 3 0 0 1 13 3h7a1 1 0 0 1 1 1v15a1 1 0 0 1-1 1h-6.5a1.5 1.5 0 0 0-3 0H4a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1zm1 2v13h5.3a3.5 3.5 0 0 1 .7-.4V6a1 1 0 0 0-1-1zm9 0a1 1 0 0 0-1 1v11.6c.2.1.5.2.7.4H19V5z',
        'learners' => 'M9 4a4 4 0 1 1 0 8 4 4 0 0 1 0-8zm0 10c4 0 7 2 7 4.5V20H2v-1.5C2 16 5 14 9 14zm7.5-9.8a4 4 0 0 1 0 7.6 6 6 0 0 0 0-7.6zM18 14.3c2.4.6 4 2.1 4 4.2V20h-4v-1.5c0-1.6-.7-3-1.9-4.1z',
        'support' => 'M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20zm0 4a3.5 3.5 0 0 1 1 6.9V14h-2v-3h1a1.5 1.5 0 1 0-1.5-1.5h-2A3.5 3.5 0 0 1 12 6zm-1 10h2v2h-2z',
    ];
@endphp

<svg {{ $attributes->merge(['class' => 'teos-icon', 'width' => 24, 'height' => 24]) }} viewBox="0 0 24 24" aria-hidden="true" focusable="false">
    <path fill="currentColor" d="{{ $paths[$name] ?? '' }}"/>
</svg>
