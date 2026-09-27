{{-- resources/views/public/home.blade.php --}}
{{-- The TEOS website's home page (from the SaaS landing reference): a blue hero with the promise, a light 3D
     scene and a real preview of the app; what TEOS does (each with a small piece of the real screen); how it works;
     time saved (clearly marked as examples); questions; a closing call to action. --}}
@extends('layouts.public')

@section('content')
    <section class="teos-hero" aria-labelledby="hero-title">
        {{-- The 3D scene loads after the page is ready, and only where it won't slow the phone down
             (resources/js/features/site/hero-scene.js). Without it the hero looks the same, just still. --}}
        <div class="teos-hero-scene" data-teos-hero-scene @unless (\App\Support\Appearance::effectsEnabled()) data-off @endunless aria-hidden="true"></div>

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
                    <a href="{{ route('demo') }}" class="teos-hero-link">{{ __('site.hero.demo') }}<x-icon name="arrow-right" :size="18" /></a>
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
                        {{-- The real "absent today" chips and summary: only the absent and late are listed. --}}
                        <ul class="teos-marking-chips teos-preview-chips" aria-label="{{ __('attendance.today.absent_list') }}">
                            @foreach ([['Kiprotich Kibet', \App\Enums\AttendanceStatus::Absent], ['Wanjiru Njoroge', \App\Enums\AttendanceStatus::Late]] as [$name, $status])
                                <li class="teos-marking-chip is-{{ $status->value }}">
                                    <span class="teos-marking-chip-toggle"><span class="teos-marking-chip-letter" aria-hidden="true">{{ $status->letter() }}</span><span>{{ $name }}</span><span class="visually-hidden">: {{ $status->label() }}</span></span>
                                </li>
                            @endforeach
                        </ul>
                        <p class="teos-marking-summary teos-preview-summary">{{ __('attendance.today.summary', ['present' => 42, 'absent' => 1, 'late' => 1, 'excused' => 0]) }}</p>
                    </div>
                </div>
                <div class="teos-preview-toast"><x-icon name="success" :size="18" />{{ __('site.preview.saved') }}</div>
            </div>
        </div>
    </section>

    {{-- What TEOS does: a bento of four, each with a small, real piece of the screen --}}
    <section id="features" class="teos-site-section" aria-labelledby="features-title">
        <div class="teos-site-container">
            <div class="teos-site-heading">
                <h2 id="features-title">{{ __('site.features.title') }}</h2>
                <p>{{ __('site.features.lead') }}</p>
            </div>

            <div class="teos-bento">
                <article class="teos-bento-cell is-wide">
                    <span class="teos-strip-icon"><x-icon name="tap" :size="22" /></span>
                    <h3>{{ __('site.features.attendance_title') }}</h3>
                    <p>{{ __('site.features.attendance_text') }}</p>
                    <div class="teos-bento-visual" aria-hidden="true">
                        <div class="teos-register-toolbar is-static">
                            <span class="teos-register-counts">
                                <span class="teos-chip teos-chip-present">P <strong>41</strong></span>
                                <span class="teos-chip teos-chip-absent">A <strong>3</strong></span>
                                <span class="teos-chip teos-chip-late">L <strong>1</strong></span>
                            </span>
                        </div>
                        @foreach ([['Daudi Mwangi', 'absent'], ['Faith Njeri', 'present']] as [$name, $mark])
                            <div class="teos-preview-row">
                                <span>{{ $name }}</span>
                                <span class="teos-preview-marks">
                                    @foreach (['present' => 'P', 'absent' => 'A', 'late' => 'L', 'excused' => 'E'] as $status => $letter)
                                        <span @class(['teos-preview-mark', 'is-'.$status => $status === $mark])>{{ $letter }}</span>
                                    @endforeach
                                </span>
                            </div>
                        @endforeach
                    </div>
                </article>

                <article class="teos-bento-cell is-tinted">
                    <span class="teos-strip-icon"><x-icon name="camera" :size="22" /></span>
                    <h3>{{ __('site.features.scan_title') }}</h3>
                    <p>{{ __('site.features.scan_text') }}</p>
                    <div class="teos-bento-visual" aria-hidden="true">
                        <p class="teos-bento-caption"><x-icon name="scan" :size="16" />{{ __('site.features.scan_read') }}</p>
                        <div class="teos-preview-row"><span>Imani Wambui</span><span class="teos-num fw-semibold">68</span></div>
                        <div class="teos-preview-row is-doubtful"><span>Jabari Kiprop</span><span class="teos-bento-flag"><x-icon name="warning" :size="14" />{{ __('site.features.scan_check') }}</span></div>
                    </div>
                </article>

                <article class="teos-bento-cell">
                    <span class="teos-strip-icon"><x-icon name="sba" :size="22" /></span>
                    <h3>{{ __('site.features.sba_title') }}</h3>
                    <p>{{ __('site.features.sba_text') }}</p>
                    <div class="teos-bento-visual" aria-hidden="true">
                        <div class="teos-bento-progress">
                            <span class="d-flex justify-content-between small fw-semibold"><span>Grade 8 East · Science</span><span class="teos-num">33/45</span></span>
                            <div class="progress"><div class="progress-bar" style="width: 73%"></div></div>
                            <span class="small text-muted">{{ __('site.features.sba_missing') }} · {{ __('site.features.sba_due') }}</span>
                        </div>
                    </div>
                </article>

                <article class="teos-bento-cell is-wide is-blue">
                    <span class="teos-strip-icon is-light"><x-icon name="timetable" :size="22" /></span>
                    <h3>{{ __('site.features.day_title') }}</h3>
                    <p>{{ __('site.features.day_text') }}</p>
                    <div class="teos-bento-visual" aria-hidden="true">
                        <div class="teos-bento-lesson">
                            <span class="teos-lesson-card-label"><x-icon name="clock" :size="14" />{{ __('site.features.day_next') }}</span>
                            <strong>Grade 7 West · Mathematics</strong>
                            <span class="teos-num">10:10-10:50</span>
                        </div>
                    </div>
                </article>
            </div>
        </div>
    </section>

    {{-- How it works: three steps on one line --}}
    <section id="how" class="teos-site-section is-tinted" aria-labelledby="how-title">
        <div class="teos-site-container">
            <div class="teos-site-heading">
                <h2 id="how-title">{{ __('site.how.title') }}</h2>
                <p>{{ __('site.how.lead') }}</p>
            </div>
            <ol class="teos-steps-row">
                @foreach ([['sign_up', 'user'], ['classes', 'learners'], ['done', 'camera']] as [$key, $icon])
                    <li>
                        <span class="teos-step-number" aria-hidden="true">{{ $loop->iteration }}</span>
                        <x-icon :name="$icon" :size="24" class="teos-step-icon" />
                        <h3>{{ __('site.how.'.$key) }}</h3>
                        <p>{{ __('site.how.'.$key.'_text') }}</p>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    {{-- Time saved: illustrative until the pilot gives real numbers --}}
    <section class="teos-site-section" aria-labelledby="time-title">
        <div class="teos-site-container teos-time">
            <div class="teos-site-heading is-left">
                <span class="teos-example-label">{{ __('site.time.label') }}</span>
                <h2 id="time-title">{{ __('site.time.title') }}</h2>
                <p>{{ __('site.time.lead') }}</p>
                <p class="small text-muted mb-0">{{ __('site.time.note') }}</p>
            </div>
            <dl class="teos-time-list">
                @foreach (['register', 'marks', 'sba'] as $key)
                    <div>
                        <dt>{{ __('site.time.'.$key) }}</dt>
                        <dd><span class="teos-time-value">{{ __('site.time.'.$key.'_value') }}</span><span class="teos-time-note">{{ __('site.time.'.$key.'_note') }}</span></dd>
                    </div>
                @endforeach
            </dl>
        </div>
    </section>

    {{-- Questions: side by side, all open (no accordion to tap through) --}}
    <section id="questions" class="teos-site-section is-tinted" aria-labelledby="faq-title">
        <div class="teos-site-container">
            <div class="teos-site-heading">
                <h2 id="faq-title">{{ __('site.faq.title') }}</h2>
            </div>
            <div class="teos-faq">
                @foreach (['privacy', 'cost', 'phone', 'permission'] as $key)
                    <div>
                        <h3>{{ __('site.faq.'.$key.'_q') }}</h3>
                        <p>{{ __('site.faq.'.$key.'_a') }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <section class="teos-site-section" aria-labelledby="cta-title">
        <div class="teos-site-container">
            <div class="teos-cta">
                <div>
                    <h2 id="cta-title">{{ __('site.cta.title') }}</h2>
                    <p>{{ __('site.cta.text') }}</p>
                </div>
                <div class="teos-cta-actions">
                    <a href="{{ route('signup') }}" class="btn btn-lg teos-btn-on-blue">{{ __('site.hero.start') }}</a>
                    <a href="{{ route('demo') }}" class="teos-hero-link">{{ __('site.hero.demo') }}<x-icon name="arrow-right" :size="18" /></a>
                </div>
            </div>
        </div>
    </section>
@endsection
