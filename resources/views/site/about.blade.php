{{-- resources/views/site/about.blade.php --}}
{{-- Why TEOS exists, the mission and the principles. Warm, human, short. --}}
@extends('layouts.public')

@section('title', __('site.meta.about_title'))
@section('description', __('site.meta.about_description'))

@section('content')
    <section class="teos-page-hero">
        <div class="teos-site-container">
            <h1>{{ __('site.about.title') }}</h1>
            <p>{{ __('site.about.lead') }}</p>
        </div>
    </section>

    <section class="teos-site-section">
        <div class="teos-site-container teos-about-grid">
            <div class="teos-prose">
                <h2 class="mt-0">{{ __('site.about.story_title') }}</h2>
                <p>{{ __('site.about.story') }}</p>
                <h2>{{ __('site.about.mission_title') }}</h2>
                <p>{{ __('site.about.mission') }}</p>
            </div>
            <div>
                <h2 class="h4 mb-0">{{ __('site.about.principles_title') }}</h2>
                <div class="teos-principles">
                    @foreach ([['ai', 'check'], ['data', 'shield'], ['phone', 'mobile']] as [$key, $icon])
                        <article>
                            <span class="teos-strip-icon"><x-icon :name="$icon" :size="22" /></span>
                            <h3>{{ __('site.about.principle_'.$key.'_title') }}</h3>
                            <p>{{ __('site.about.principle_'.$key) }}</p>
                        </article>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    <section class="teos-site-section pt-0">
        <div class="teos-site-container">
            <div class="teos-cta">
                <div>
                    <h2>{{ __('site.cta.title') }}</h2>
                    <p>{{ __('site.cta.text') }}</p>
                </div>
                <div class="teos-cta-actions">
                    <a href="{{ route('signup') }}" class="btn btn-lg teos-btn-on-blue">{{ __('site.hero.start') }}</a>
                    <a href="{{ route('contact') }}" class="teos-hero-link">{{ __('site.nav.contact') }}<x-icon name="arrow-right" :size="18" /></a>
                </div>
            </div>
        </div>
    </section>
@endsection
