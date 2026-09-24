{{-- resources/views/layouts/partials/bottom-nav.blade.php --}}
{{-- Phones only, signed-in users only; hidden from 768px up, where the same slots show in the top bar. --}}
@auth
    <nav class="teos-bottomnav" aria-label="{{ __('ui.nav.main') }}">
        @include('layouts.partials.nav-slots')
    </nav>
@endauth
