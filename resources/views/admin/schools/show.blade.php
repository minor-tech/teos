{{-- resources/views/admin/schools/show.blade.php --}}
@extends('layouts.app')

@section('title', $school->name)

@section('content')
    <div class="d-flex justify-content-between align-items-start gap-2 mb-3">
        <h1 class="teos-page-title mb-0">{{ $school->name }}</h1>
        @include('admin.schools.partials.status-badge', ['status' => $school->status, 'personal' => $school->is_personal])
    </div>

    <section class="teos-section">
        <h2 class="teos-section-title">{{ __('admin.schools.facts') }}</h2>
        <dl class="teos-facts">
            <dt>{{ __('admin.schools.county') }}</dt><dd>{{ $school->county }}</dd>
            <dt>{{ __('admin.schools.sub_county') }}</dt><dd>{{ $school->sub_county ?? __('admin.schools.unknown') }}</dd>
            <dt>{{ __('admin.schools.type') }}</dt><dd>{{ $school->type?->label() ?? __('admin.schools.personal_badge') }}</dd>
            <dt>{{ __('admin.schools.knec_code') }}</dt><dd>{{ $school->knec_code ?? __('admin.schools.unknown') }}</dd>
            <dt>{{ __('admin.schools.plan') }}</dt><dd>{{ $school->plan->label() }}</dd>
            <dt>{{ __('admin.schools.added_by') }}</dt><dd>{{ $school->creator?->name ?? __('admin.schools.unknown') }}</dd>
            <dt>{{ __('admin.schools.added_on') }}</dt><dd>{{ $school->created_at->format('j M Y') }}</dd>
        </dl>
    </section>

    <section class="teos-section">
        <h2 class="teos-section-title">{{ __('admin.schools.setup') }}</h2>
        <p class="mb-1">{{ $has_school_admin ? __('admin.schools.has_admin') : __('admin.schools.no_admin') }}</p>
        <p class="mb-1">{{ trans_choice('admin.schools.teachers', $approved_teachers, ['count' => $approved_teachers]) }}</p>
        <p class="text-muted small">{{ __('admin.schools.setup_more') }}</p>
    </section>

    <section class="teos-section">
        <h2 class="teos-section-title">{{ __('admin.schools.teachers_title') }}</h2>
        @forelse ($teachers as $teacher)
            <div class="teos-list-row">
                <span class="fw-semibold">{{ $teacher->name }}</span>
                <span class="text-muted small">
                    {{ $teacher->phone_display }}
                    · {{ $teacher->roles->map(fn ($role) => \App\Enums\Role::from($role->name)->label())->implode(', ') }}
                    @unless ($teacher->is_active) · <span class="text-danger">{{ __('admin.schools.inactive') }}</span> @endunless
                    @if ($teacher->awaiting_approval) · <span class="badge text-bg-warning">{{ __('schools.join.waiting_badge') }}</span> @endif
                </span>
                <span class="text-muted small">
                    {{ $teacher->last_login_at ? __('admin.schools.last_sign_in', ['when' => \Illuminate\Support\Carbon::parse($teacher->last_login_at)->diffForHumans()]) : __('admin.schools.never_signed_in') }}
                </span>
                {{-- Simple check for the button; the policy decides when it is used. --}}
                @if ($teacher->is_active && $school->status !== \App\Enums\SchoolStatus::Suspended && ! $teacher->roles->contains('name', \App\Enums\Role::SuperAdmin->value))
                    <span class="mt-2">
                        <x-button variant="outline-secondary" size="sm" :href="route('admin.support.confirm', $teacher)">{{ __('admin.support.sign_in_as') }}</x-button>
                    </span>
                @endif
            </div>
        @empty
            <p class="text-muted">{{ __('admin.schools.no_teachers') }}</p>
        @endforelse
        <div class="mt-2">{{ $teachers->onEachSide(1)->links() }}</div>
    </section>

    @if ($joinRequests->isNotEmpty())
        <section class="teos-section">
            <h2 class="teos-section-title">{{ __('schools.join.console_title') }}</h2>
            @foreach ($joinRequests as $joinRequest)
                <div class="teos-list-row">
                    <span>{{ $joinRequest->user->name }} · {{ $joinRequest->created_at->diffForHumans() }}</span>
                </div>
            @endforeach
            <p class="text-muted small">{{ __('schools.join.console_help') }}</p>
        </section>
    @endif

    <section class="teos-section">
        <h2 class="teos-section-title">{{ __('admin.schools.claims_title') }}</h2>
        @forelse ($claims as $claim)
            <a href="{{ route('admin.claims.show', $claim->id) }}" class="teos-list-row">
                <span>{{ __('admin.schools.claim_line', [
                    'name' => $claim->user->name,
                    'position' => $claim->position->label(),
                    'status' => $claim->status->label(),
                    'when' => $claim->created_at->diffForHumans(),
                ]) }}</span>
                @if ($claim->note)
                    <span class="text-muted small">{{ $claim->note }}</span>
                @endif
            </a>
        @empty
            <p class="text-muted">{{ __('admin.schools.no_claims') }}</p>
        @endforelse
    </section>

    @if ($similar->isNotEmpty())
        <section class="teos-section">
            <h2 class="teos-section-title">{{ __('admin.merge.similar_title') }}</h2>
            <p class="text-muted small">{{ __('admin.merge.similar_help') }}</p>
            @foreach ($similar as $other)
                <div class="teos-list-row">
                    <span class="fw-semibold">{{ $other->name }}</span>
                    <span class="text-muted small">{{ collect([$other->sub_county, $other->county])->filter()->implode(' · ') }}</span>
                    <span class="d-flex flex-wrap gap-2 mt-2">
                        <x-button variant="outline-primary" size="sm" :href="route('admin.schools.show', $other)">{{ __('admin.merge.open') }}</x-button>
                        <x-button variant="outline-secondary" size="sm" :href="route('admin.schools.merge', [$other, $school])">{{ __('admin.merge.merge_into_this') }}</x-button>
                    </span>
                </div>
            @endforeach
        </section>
    @endif

    <section class="teos-section">
        <h2 class="teos-section-title">{{ __('admin.schools.status_title') }}</h2>
        @if ($school->status === \App\Enums\SchoolStatus::Suspended)
            <x-safe-form :action="route('admin.schools.unsuspend', $school)">
                <div class="d-grid"><x-button variant="success">{{ __('admin.schools.unsuspend') }}</x-button></div>
            </x-safe-form>
        @else
            <div class="d-grid">
                <x-button variant="outline-secondary" :href="route('admin.schools.suspend.confirm', $school)">{{ __('admin.schools.suspend') }}</x-button>
            </div>
        @endif
    </section>

    <section class="teos-section">
        <h2 class="teos-section-title">{{ __('admin.schools.plan_title') }}</h2>
        <x-safe-form :action="route('admin.schools.plan', $school)">
            <x-select name="plan" :label="__('admin.schools.plan')" :options="$plans" :selected="$school->plan->value" />
            <div class="d-grid"><x-button variant="outline-primary">{{ __('admin.schools.plan_save') }}</x-button></div>
        </x-safe-form>
    </section>
@endsection
