{{-- resources/views/partials/brand.blade.php --}}
{{-- Mark + wordmark, linking home (Today when signed in, the website otherwise). --}}
<a href="{{ auth()->check() ? route('home') : url('/') }}" class="teos-brand" aria-label="{{ __('ui.app_name') }} {{ __('ui.home') }}">
    @include('partials.brand-mark')
    <span class="teos-brand-word">{{ __('ui.app_name') }}</span>
</a>
