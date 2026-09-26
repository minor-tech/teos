{{-- resources/views/admin/home.blade.php --}}
@extends('layouts.app')

@section('title', __('admin.home.title'))

@section('content')
    <h1 class="teos-page-title">{{ __('home.greeting', ['name' => auth()->user()->name]) }}</h1>
    @include('partials.calendar-line')

    <section class="teos-section">
        <h2 class="teos-section-title">{{ __('admin.home.attention') }}</h2>

        <a href="{{ route('admin.claims.index') }}" class="teos-list-row">
            <span class="fw-semibold">{{ trans_choice('admin.home.pending_claims', $pendingClaims, ['count' => $pendingClaims]) }}</span>
        </a>

        <h3 class="h6 fw-bold">{{ __('admin.home.new_schools_title') }}</h3>
        @forelse ($newSchools as $school)
            <a href="{{ route('admin.schools.show', $school) }}" class="teos-list-row">
                <span class="fw-semibold">{{ $school->name }}</span>
                <span class="text-muted small">{{ $school->county }} · {{ $school->created_at->diffForHumans() }}</span>
            </a>
        @empty
            <p class="text-muted">{{ __('admin.home.no_new_schools') }}</p>
        @endforelse
    </section>

    <section class="teos-section">
        <h2 class="teos-section-title">{{ __('admin.numbers.title') }}</h2>
        <div class="row g-2">
            @foreach ([
                ['teachers', __('admin.numbers.teachers'), trans_choice('admin.numbers.deactivated', $numbers['deactivated'], ['count' => $numbers['deactivated']])],
                ['active_this_week', __('admin.numbers.active_this_week'), null],
                ['schools', __('admin.numbers.schools'), __('admin.numbers.schools_split', ['teacher_mode' => $numbers['teacher_mode'], 'claimed' => $numbers['claimed'], 'suspended' => $numbers['suspended']])],
                ['new_teachers', __('admin.numbers.new_teachers'), trans_choice('admin.numbers.new_schools', $numbers['new_schools'], ['count' => $numbers['new_schools']])],
                ['personal_workspaces', __('admin.numbers.personal_workspaces'), null],
                ['support_sessions', __('admin.numbers.support_sessions'), null],
            ] as [$key, $label, $note])
                <div class="col-6">
                    <div class="teos-number">
                        <span class="teos-number-value">{{ number_format($numbers[$key]) }}</span>
                        <span class="teos-number-label">{{ $label }}</span>
                        @if ($note)
                            <span class="teos-number-note">{{ $note }}</span>
                        @endif
                    </div>
                </div>
            @endforeach
            <div class="col-6">
                <div class="teos-number">
                    <span class="teos-number-value">—</span>
                    <span class="teos-number-label">{{ __('admin.numbers.scans') }}</span>
                    <span class="teos-number-note">{{ __('admin.numbers.scans_later') }}</span>
                </div>
            </div>
        </div>
    </section>

    <div class="d-grid gap-2">
        <x-button variant="outline-primary" :href="route('admin.schools.index')">{{ __('admin.home.all_schools') }}</x-button>
        <x-button variant="outline-secondary" :href="route('admin.scan-accuracy')">{{ __('admin.accuracy.link') }}</x-button>
        @can('sba.deadlines.manage')
            <x-button variant="outline-secondary" :href="route('admin.sba-deadlines.index')">{{ __('sba.admin.link') }}</x-button>
        @endcan
    </div>
@endsection
