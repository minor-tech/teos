{{-- resources/views/home.blade.php --}}
{{-- Signed-in placeholder home until teacher features arrive. --}}
@extends('layouts.app')

@section('title', __('home.title'))

@section('content')
    <h1 class="teos-page-title">{{ __('home.greeting', ['name' => auth()->user()->name]) }}</h1>
    @include('partials.calendar-line')
    <p class="text-muted">{{ __('home.tagline') }}</p>
    @if ($school && ! $personal)
        <p>{{ trans_choice('home.colleagues', $colleagues, ['count' => $colleagues, 'school' => $school->name]) }}</p>
    @endif

    @if ($setupSteps)
        @include('home.partials.setup-checklist', ['steps' => $setupSteps])
    @endif

    @if ($unconfirmed)
        <x-alert type="info">{{ __('schools.join.unconfirmed_notice') }}</x-alert>
    @endif

    @if ($recentlyRemoved)
        <x-alert type="warning">{{ __('schools.join.removed_notice', ['school' => $recentlyRemoved->school->name, 'reason' => $recentlyRemoved->decision_reason]) }}</x-alert>
    @endif

    @if ($personal)
        <div class="card mb-3">
            <div class="card-body">
                <p class="mb-2">{{ __('schools.workspace.card') }}</p>
                <x-button variant="outline-primary" size="sm" :href="route('school.join')">{{ __('schools.workspace.join_action') }}</x-button>
            </div>
        </div>
    @endif
    @if ($supportVisit)
        <p class="text-muted small">{{ __('admin.support.teacher_notice', ['date' => $supportVisit->started_at->format('j M')]) }}</p>
    @endif

    @if ($recentlyApproved)
        <x-alert type="success">{{ __('schools.join.approved_card', ['school' => $school?->name]) }}</x-alert>
    @endif

    @if ($pendingJoinRequests > 0)
        <a href="{{ route('school.join-requests') }}" class="teos-list-row">
            <span class="fw-semibold">{{ trans_choice('schools.join.admin_card', $pendingJoinRequests, ['count' => $pendingJoinRequests]) }}</span>
        </a>
    @endif

    @if ($decidedClaim)
        <x-alert :type="$decidedClaim->status === \App\Enums\ClaimStatus::Approved ? 'success' : 'warning'">
            {{ $decidedClaim->status === \App\Enums\ClaimStatus::Approved
                ? __('schools.claim.approved_card', ['school' => $decidedClaim->school->name])
                : __('schools.claim.rejected_card', ['school' => $decidedClaim->school->name, 'reason' => $decidedClaim->decision_reason]) }}
        </x-alert>
    @endif

    @if ($pendingClaim)
        <div class="card mb-3">
            <div class="card-body">
                <p class="mb-2">{{ __('schools.claim.pending_card', ['school' => $school?->name]) }}</p>
                <x-safe-form :action="route('school.claim.cancel', $pendingClaim)">
                    <x-button variant="outline-secondary" size="sm">{{ __('schools.claim.cancel') }}</x-button>
                </x-safe-form>
            </div>
        </div>
    @elseif ($canClaim)
        <div class="card mb-3">
            <div class="card-body">
                <p class="mb-2">{{ __('schools.claim.invite_card') }}</p>
                <x-button variant="outline-primary" size="sm" :href="route('school.claim')">{{ __('schools.claim.invite_action') }}</x-button>
            </div>
        </div>
    @endif

    <x-empty-state :title="__('home.coming_soon')" />
@endsection
