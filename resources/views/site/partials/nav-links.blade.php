{{-- resources/views/site/partials/nav-links.blade.php --}}
{{-- The website's links (header on larger screens, the menu on phones). --}}
<a href="{{ url('/') }}#features">{{ __('site.nav.features') }}</a>
<a href="{{ route('demo') }}" @if (request()->routeIs('demo*')) aria-current="page" @endif>{{ __('site.nav.demo') }}</a>
<a href="{{ route('about') }}" @if (request()->routeIs('about')) aria-current="page" @endif>{{ __('site.nav.about') }}</a>
<a href="{{ route('contact') }}" @if (request()->routeIs('contact*')) aria-current="page" @endif>{{ __('site.nav.contact') }}</a>
