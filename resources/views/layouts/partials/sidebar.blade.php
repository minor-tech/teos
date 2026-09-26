{{-- resources/views/layouts/partials/sidebar.blade.php --}}
{{-- Desktops: the white sidebar with the whole menu, grouped (App\Support\Navigation). --}}
@auth
    <aside class="teos-sidebar" aria-label="{{ __('ui.nav.sections') }}">
        @include('partials.brand')

        <nav aria-label="{{ __('ui.nav.main') }}">
            @include('layouts.partials.menu', ['groups' => \App\Support\Navigation::for(auth()->user())])
        </nav>
    </aside>
@endauth
