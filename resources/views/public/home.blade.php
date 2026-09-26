{{-- resources/views/public/home.blade.php --}}
{{-- The TEOS website's home page (from the SaaS landing reference): a blue hero with the promise and one real
     preview of the app, then what TEOS does. The rest of the page (how it works, time saved, questions) is Sprint D2. --}}
@extends('layouts.public')

@section('content')
    <section class="teos-hero" aria-labelledby="hero-title">
        <div class="teos-site-container teos-hero-grid">
            <div class="teos-hero-copy">
                <h1 id="hero-title" class="teos-hero-title">
                    {{ __('site.hero.title_before') }}
                    <span class="teos-hero-mark">{{ __('site.hero.title_mark') }}</span>
                    {{ __('site.hero.title_after') }}
                </h1>
                <p class="teos-hero-lead">{{ __('site.hero.lead') }}</p>
                <div class="teos-hero-actions">
                    <a href="{{ route('signup') }}" class="btn btn-lg teos-btn-on-blue">{{ __('site.hero.start') }}</a>
                    <a href="#features" class="teos-hero-link">{{ __('site.hero.how') }}<x-icon name="arrow-right" :size="18" /></a>
                </div>
            </div>

            {{-- A real piece of the app, not a screenshot: the same components the teacher will use. --}}
            <div class="teos-hero-preview" role="img" aria-label="{{ __('site.preview.label') }}">
                <div class="teos-preview-window">
                    <p class="teos-preview-greeting">{{ __('site.preview.greeting') }}</p>
                    <div class="teos-preview-stats">
                        <div class="teos-stat-card">
                            <span class="teos-stat-top"><span class="teos-stat-label">{{ __('site.preview.present') }}</span><span class="teos-stat-icon"><x-icon name="attendance" :size="18" /></span></span>
                            <span class="teos-stat-value">94%</span>
                        </div>
                        <div class="teos-stat-card">
                            <span class="teos-stat-top"><span class="teos-stat-label">{{ __('site.preview.scans') }}</span><span class="teos-stat-icon is-warning"><x-icon name="scan" :size="18" /></span></span>
                            <span class="teos-stat-value">2</span>
                        </div>
                    </div>
                    <div class="teos-preview-register">
                        <p class="teos-preview-register-title">{{ __('site.preview.register') }}</p>
                        @foreach ([['Achieng Otieno', 'present'], ['Kiprotich Kibet', 'absent'], ['Wanjiru Njoroge', 'present']] as [$name, $mark])
                            <div class="teos-preview-row">
                                <span>{{ $name }}</span>
                                <span class="teos-preview-marks">
                                    @foreach (['present' => 'P', 'absent' => 'A', 'late' => 'L'] as $status => $letter)
                                        <span @class(['teos-preview-mark', 'is-'.$status => $status === $mark])>{{ $letter }}</span>
                                    @endforeach
                                </span>
                            </div>
                        @endforeach
                    </div>
                </div>
                <div class="teos-preview-toast"><x-icon name="success" :size="18" />{{ __('site.preview.saved') }}</div>
            </div>
        </div>
    </section>

    <section id="features" class="teos-site-strip" aria-label="{{ __('site.nav.features') }}">
        <div class="teos-site-container">
            <ul class="teos-strip">
                <li><span class="teos-strip-icon"><x-icon name="tap" :size="22" /></span>{{ __('site.strip.attendance') }}</li>
                <li><span class="teos-strip-icon"><x-icon name="camera" :size="22" /></span>{{ __('site.strip.scan') }}</li>
                <li><span class="teos-strip-icon"><x-icon name="sba" :size="22" /></span>{{ __('site.strip.sba') }}</li>
                <li><span class="teos-strip-icon"><x-icon name="timetable" :size="22" /></span>{{ __('site.strip.day') }}</li>
            </ul>
        </div>
    </section>
@endsection
