{{-- resources/views/admin/home.blade.php --}}
@extends('layouts.app')

@section('title', __('admin.home.title'))

@section('content')
    <h1 class="teos-page-title">{{ __('home.greeting', ['name' => auth()->user()->name]) }}</h1>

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
        <h2 class="teos-section-title">{{ __('admin.home.this_week') }}</h2>
        <div class="row g-2">
            <div class="col-6">
                <div class="teos-stat">{{ trans_choice('admin.home.new_teachers', $newTeachersCount, ['count' => $newTeachersCount]) }}</div>
            </div>
            <div class="col-6">
                <div class="teos-stat">{{ trans_choice('admin.home.new_schools', $newSchoolsCount, ['count' => $newSchoolsCount]) }}</div>
            </div>
        </div>
    </section>

    <div class="d-grid">
        <x-button variant="outline-primary" :href="route('admin.schools.index')">{{ __('admin.home.all_schools') }}</x-button>
    </div>
@endsection
