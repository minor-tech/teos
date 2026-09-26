{{-- resources/views/admin/schools/show.blade.php --}}
@extends('layouts.app')

@section('title', $school->name)

@section('content')
    <x-page-header :title="$school->name" :back="route('admin.schools.index')" :back-label="__('admin.schools.title')" :subtitle="collect([$school->sub_county, $school->county])->filter()->implode(' · ')">
        @include('admin.schools.partials.status-badge', ['status' => $school->status, 'personal' => $school->is_personal])
    </x-page-header>

    <div class="teos-detail">
        <div class="teos-detail-facts">
            <section class="teos-card" aria-labelledby="facts-title">
                <h2 id="facts-title" class="teos-card-title mb-3">{{ __('admin.schools.facts') }}</h2>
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

            <section class="teos-card" aria-labelledby="setup-title">
                <h2 id="setup-title" class="teos-card-title mb-3">{{ __('admin.schools.setup') }}</h2>
                <ul class="teos-rows">
                    <li><div class="teos-rows-item">
                        <span class="teos-todo-icon {{ $has_school_admin ? 'is-success' : 'is-warning' }}"><x-icon name="{{ $has_school_admin ? 'success' : 'warning' }}" :size="18" /></span>
                        <span class="teos-rows-main"><span class="teos-rows-title">{{ $has_school_admin ? __('admin.schools.has_admin') : __('admin.schools.no_admin') }}</span></span>
                    </div></li>
                    <li><div class="teos-rows-item">
                        <span class="teos-todo-icon"><x-icon name="learners" :size="18" /></span>
                        <span class="teos-rows-main"><span class="teos-rows-title">{{ trans_choice('admin.schools.teachers', $approved_teachers, ['count' => $approved_teachers]) }}</span></span>
                    </div></li>
                </ul>
                <p class="text-muted small mb-0 mt-2">{{ __('admin.schools.setup_more') }}</p>
            </section>
        </div>

        <div class="teos-detail-main">
            <section class="teos-card" aria-labelledby="teachers-title">
                <h2 id="teachers-title" class="teos-card-title mb-3">{{ __('admin.schools.teachers_title') }}</h2>
                @if ($teachers->isEmpty())
                    <p class="text-muted mb-0">{{ __('admin.schools.no_teachers') }}</p>
                @else
                    <ul class="teos-rows">
                        @foreach ($teachers as $teacher)
                            <li>
                                <div class="teos-rows-item teos-rows-wrap">
                                    <span class="teos-avatar" aria-hidden="true">{{ \App\Support\Initials::of($teacher->name) }}</span>
                                    <span class="teos-rows-main">
                                        <span class="teos-rows-title">
                                            {{ $teacher->name }}
                                            @unless ($teacher->is_active) <span class="badge text-bg-danger">{{ __('admin.schools.inactive') }}</span> @endunless
                                            @if ($teacher->awaiting_approval) <span class="badge text-bg-warning">{{ __('schools.join.waiting_badge') }}</span> @endif
                                        </span>
                                        <span class="teos-rows-meta">{{ $teacher->phone_display }} · {{ $teacher->roles->map(fn ($role) => \App\Enums\Role::from($role->name)->label())->implode(', ') }}</span>
                                        <span class="teos-rows-meta">{{ $teacher->last_login_at ? __('admin.schools.last_sign_in', ['when' => \Illuminate\Support\Carbon::parse($teacher->last_login_at)->diffForHumans()]) : __('admin.schools.never_signed_in') }}</span>
                                    </span>
                                    {{-- Simple check for the button; the policy decides when it is used. --}}
                                    @if ($teacher->is_active && $school->status !== \App\Enums\SchoolStatus::Suspended && ! $teacher->roles->contains('name', \App\Enums\Role::SuperAdmin->value))
                                        <x-button variant="outline-secondary" size="sm" :href="route('admin.support.confirm', $teacher)"><x-icon name="support" :size="16" />{{ __('admin.support.sign_in_as') }}</x-button>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ul>
                    <div class="mt-3">{{ $teachers->onEachSide(1)->links() }}</div>
                @endif
            </section>

            @if ($joinRequests->isNotEmpty())
                <section class="teos-card" aria-labelledby="join-title">
                    <h2 id="join-title" class="teos-card-title mb-3">{{ __('schools.join.console_title') }}</h2>
                    <ul class="teos-rows">
                        @foreach ($joinRequests as $joinRequest)
                            <li><div class="teos-rows-item"><span class="teos-rows-main"><span class="teos-rows-title">{{ $joinRequest->user->name }}</span><span class="teos-rows-meta">{{ $joinRequest->created_at->diffForHumans() }}</span></span></div></li>
                        @endforeach
                    </ul>
                    <p class="text-muted small mb-0 mt-2">{{ __('schools.join.console_help') }}</p>
                </section>
            @endif

            <section class="teos-card" aria-labelledby="claims-title">
                <h2 id="claims-title" class="teos-card-title mb-3">{{ __('admin.schools.claims_title') }}</h2>
                @if ($claims->isEmpty())
                    <p class="text-muted mb-0">{{ __('admin.schools.no_claims') }}</p>
                @else
                    <ul class="teos-rows">
                        @foreach ($claims as $claim)
                            <li>
                                <a href="{{ route('admin.claims.show', $claim->id) }}">
                                    <span class="teos-rows-main">
                                        <span class="teos-rows-title">{{ __('admin.schools.claim_line', [
                                            'name' => $claim->user->name,
                                            'position' => $claim->position->label(),
                                            'status' => $claim->status->label(),
                                            'when' => $claim->created_at->diffForHumans(),
                                        ]) }}</span>
                                        @if ($claim->note)
                                            <span class="teos-rows-meta">{{ $claim->note }}</span>
                                        @endif
                                    </span>
                                    <x-icon name="next" :size="18" class="teos-rows-chevron" />
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>

            @if ($similar->isNotEmpty())
                <section class="teos-card" aria-labelledby="similar-title">
                    <h2 id="similar-title" class="teos-card-title mb-1">{{ __('admin.merge.similar_title') }}</h2>
                    <p class="text-muted small">{{ __('admin.merge.similar_help') }}</p>
                    <ul class="teos-rows">
                        @foreach ($similar as $other)
                            <li>
                                <div class="teos-rows-item teos-rows-wrap">
                                    <span class="teos-rows-main">
                                        <span class="teos-rows-title">{{ $other->name }}</span>
                                        <span class="teos-rows-meta">{{ collect([$other->sub_county, $other->county])->filter()->implode(' · ') }}</span>
                                    </span>
                                    <span class="teos-actions">
                                        <x-button variant="outline-secondary" size="sm" :href="route('admin.schools.show', $other)">{{ __('admin.merge.open') }}</x-button>
                                        <x-button variant="outline-secondary" size="sm" :href="route('admin.schools.merge', [$other, $school])"><x-icon name="merge" :size="16" />{{ __('admin.merge.merge_into_this') }}</x-button>
                                    </span>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif
        </div>

        <div class="teos-detail-actions">
            <section class="teos-card" aria-labelledby="plan-title">
                <h2 id="plan-title" class="teos-card-title mb-3">{{ __('admin.schools.plan_title') }}</h2>
                <x-safe-form :action="route('admin.schools.plan', $school)">
                    <x-select name="plan" :label="__('admin.schools.plan')" :options="$plans" :selected="$school->plan->value" />
                    <div class="d-grid"><x-button variant="outline-secondary">{{ __('admin.schools.plan_save') }}</x-button></div>
                </x-safe-form>
            </section>

            <section class="teos-card" aria-labelledby="status-title">
                <h2 id="status-title" class="teos-card-title mb-3">{{ __('admin.schools.status_title') }}</h2>
                @if ($school->status === \App\Enums\SchoolStatus::Suspended)
                    <x-safe-form :action="route('admin.schools.unsuspend', $school)">
                        <div class="d-grid"><x-button variant="success">{{ __('admin.schools.unsuspend') }}</x-button></div>
                    </x-safe-form>
                @else
                    <div class="d-grid">
                        <x-button variant="outline-danger" :href="route('admin.schools.suspend.confirm', $school)">{{ __('admin.schools.suspend') }}</x-button>
                    </div>
                @endif
            </section>
        </div>
    </div>
@endsection
