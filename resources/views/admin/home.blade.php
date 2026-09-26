{{-- resources/views/admin/home.blade.php --}}
{{-- The super admin console (from the admin reference): platform numbers as cards across the top, then what
     needs attention and the schools that joined this week. --}}
@extends('layouts.app')

@section('title', __('admin.home.title'))

@section('content')
    <x-page-header :title="__('home.greeting', ['name' => auth()->user()->name])">
        <p class="teos-page-subtitle">{{ now()->translatedFormat('l j F') }}@include('partials.calendar-line', ['inline' => true])</p>
        <x-slot:actions>
            <x-button variant="outline-secondary" :href="route('admin.scan-accuracy')"><x-icon name="chart-bar" :size="18" />{{ __('admin.accuracy.link') }}</x-button>
            <x-button :href="route('admin.schools.index')"><x-icon name="school" :size="18" />{{ __('admin.home.all_schools') }}</x-button>
        </x-slot:actions>
    </x-page-header>

    <section class="mb-4" aria-labelledby="numbers-title">
        <h2 id="numbers-title" class="visually-hidden">{{ __('admin.numbers.title') }}</h2>
        <div class="teos-stat-grid teos-stat-grid-wide">
            @foreach ([
                ['teachers', 'learners', __('admin.numbers.teachers'), trans_choice('admin.numbers.deactivated', $numbers['deactivated'], ['count' => $numbers['deactivated']])],
                ['active_this_week', 'activity', __('admin.numbers.active_this_week'), null],
                ['schools', 'school', __('admin.numbers.schools'), __('admin.numbers.schools_split', ['teacher_mode' => $numbers['teacher_mode'], 'claimed' => $numbers['claimed'], 'suspended' => $numbers['suspended']])],
                ['new_teachers', 'user', __('admin.numbers.new_teachers'), trans_choice('admin.numbers.new_schools', $numbers['new_schools'], ['count' => $numbers['new_schools']])],
                ['personal_workspaces', 'teacher', __('admin.numbers.personal_workspaces'), null],
                ['support_sessions', 'support', __('admin.numbers.support_sessions'), null],
            ] as [$key, $icon, $label, $note])
                <div class="teos-stat-card">
                    <span class="teos-stat-top">
                        <span class="teos-stat-label">{{ $label }}</span>
                        <span class="teos-stat-icon"><x-icon :name="$icon" :size="18" /></span>
                    </span>
                    <span class="teos-stat-value">{{ number_format($numbers[$key]) }}</span>
                    @if ($note)
                        <span class="teos-stat-note">{{ $note }}</span>
                    @endif
                </div>
            @endforeach
            <div class="teos-stat-card">
                <span class="teos-stat-top">
                    <span class="teos-stat-label">{{ __('admin.numbers.scans') }}</span>
                    <span class="teos-stat-icon"><x-icon name="scan" :size="18" /></span>
                </span>
                <span class="teos-stat-value">–</span>
                <span class="teos-stat-note">{{ __('admin.numbers.scans_later') }}</span>
            </div>
        </div>
    </section>

    <div class="teos-columns">
        <section class="teos-card" aria-labelledby="attention-title">
            <div class="teos-card-head">
                <h2 id="attention-title" class="teos-card-title">{{ __('admin.home.attention') }}</h2>
                @if ($pendingClaims > 0)
                    <span class="teos-card-count">{{ $pendingClaims }}</span>
                @endif
            </div>
            <ul class="teos-todo">
                <li>
                    <span class="teos-todo-icon {{ $pendingClaims > 0 ? 'is-warning' : 'is-success' }}"><x-icon name="claims" :size="20" /></span>
                    <span class="teos-todo-text">{{ trans_choice('admin.home.pending_claims', $pendingClaims, ['count' => $pendingClaims]) }}</span>
                    <a href="{{ route('admin.claims.index') }}" class="btn btn-sm btn-outline-secondary">{{ __('admin.nav.claims') }}</a>
                </li>
                @can('sba.deadlines.manage')
                    <li>
                        <span class="teos-todo-icon"><x-icon name="sba" :size="20" /></span>
                        <span class="teos-todo-text">{{ __('sba.admin.link') }}</span>
                        <a href="{{ route('admin.sba-deadlines.index') }}" class="btn btn-sm btn-outline-secondary">{{ __('today.actions.tasks') }}</a>
                    </li>
                @endcan
            </ul>
        </section>

        <section class="teos-card" aria-labelledby="new-schools-title">
            <div class="teos-card-head">
                <div>
                    <h2 id="new-schools-title" class="teos-card-title">{{ __('admin.home.new_schools_title') }}</h2>
                </div>
                <a href="{{ route('admin.schools.index') }}" class="btn btn-sm btn-outline-secondary">{{ __('admin.nav.schools') }}</a>
            </div>
            @if ($newSchools->isEmpty())
                <p class="text-muted mb-0">{{ __('admin.home.no_new_schools') }}</p>
            @else
                <ul class="teos-rows">
                    @foreach ($newSchools as $school)
                        <li>
                            <a href="{{ route('admin.schools.show', $school) }}">
                                <span class="teos-avatar" aria-hidden="true">{{ \App\Support\Initials::of(str_replace(['DEMO —', '[Demo]'], '', $school->name)) }}</span>
                                <span class="teos-rows-main">
                                    <span class="teos-rows-title">{{ $school->name }}</span>
                                    <span class="teos-rows-meta">{{ $school->county }} · {{ $school->created_at->diffForHumans() }}</span>
                                </span>
                                <x-icon name="next" :size="18" class="teos-rows-chevron" />
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>
@endsection
