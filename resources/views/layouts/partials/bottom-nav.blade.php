{{-- resources/views/layouts/partials/bottom-nav.blade.php --}}
{{-- Phones only; hidden from 768px up, where the same slots show in the top bar. --}}
<nav class="teos-bottomnav" aria-label="{{ __('ui.nav.main') }}">
    @include('layouts.partials.nav-slots')
</nav>
