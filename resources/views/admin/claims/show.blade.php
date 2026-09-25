{{-- resources/views/admin/claims/show.blade.php --}}
@extends('layouts.app')

@section('title', __('admin.claims.detail_title', ['name' => $claim->user->name, 'school' => $claim->school->name]))

@section('content')
    <h1 class="teos-page-title">{{ __('admin.claims.detail_title', ['name' => $claim->user->name, 'school' => $claim->school->name]) }}</h1>

    <section class="teos-section">
        <h2 class="teos-section-title">{{ __('admin.claims.claimant') }}</h2>
        <dl class="teos-facts">
            <dt>{{ __('admin.claims.position') }}</dt><dd>{{ $claim->position->label() }}</dd>
            <dt>{{ __('admin.claims.note') }}</dt><dd>{{ $claim->note ?? __('admin.claims.no_note') }}</dd>
            <dt>{{ __('admin.claims.asked') }}</dt><dd>{{ $claim->created_at->diffForHumans() }}</dd>
        </dl>
        <div class="d-grid mt-3">
            <x-button variant="outline-primary" :href="'tel:'.$claim->user->phone">{{ __('admin.claims.call', ['phone' => $claim->user->phone_display]) }}</x-button>
        </div>
    </section>

    <section class="teos-section">
        <h2 class="teos-section-title">{{ __('admin.claims.school') }}</h2>
        <a href="{{ route('admin.schools.show', $claim->school) }}" class="teos-list-row">
            <span class="d-flex justify-content-between align-items-start gap-2">
                <span class="fw-semibold">{{ $claim->school->name }}</span>
                @include('admin.schools.partials.status-badge', ['status' => $claim->school->status])
            </span>
            <span class="text-muted small">
                {{ collect([$claim->school->sub_county, $claim->school->county])->filter()->implode(' · ') }}
                · {{ trans_choice('admin.claims.colleagues', $colleagues, ['count' => $colleagues]) }}
            </span>
        </a>

        @if ($otherClaims->isNotEmpty())
            <h3 class="h6 fw-bold mt-3">{{ __('admin.claims.other_claims') }}</h3>
            @foreach ($otherClaims as $other)
                <a href="{{ route('admin.claims.show', $other->id) }}" class="teos-list-row">
                    <span>{{ $other->user->name }} · {{ $other->status->label() }}</span>
                </a>
            @endforeach
        @endif
    </section>

    <section class="teos-section">
        <h2 class="teos-section-title">{{ __('admin.claims.decision') }}</h2>

        @if ($claim->isPending())
            @can('approve', $claim)
                <p class="text-muted small">{{ __('admin.claims.approve_help') }}</p>
                <x-safe-form :action="route('admin.claims.approve', $claim->id)" class="mb-4">
                    <div class="d-grid"><x-button variant="success">{{ __('admin.claims.approve') }}</x-button></div>
                </x-safe-form>
            @else
                <x-alert type="warning">{{ __('admin.claims.school_not_available') }}</x-alert>
            @endcan

            <x-safe-form :action="route('admin.claims.reject', $claim->id)">
                <x-textarea name="reason" :label="__('admin.claims.reason')" maxlength="500" required />
                <div class="d-grid"><x-button variant="outline-secondary">{{ __('admin.claims.reject') }}</x-button></div>
            </x-safe-form>
        @else
            <p>{{ __('admin.claims.decided_by', [
                'status' => $claim->status->label(),
                'name' => $claim->decidedBy?->name ?? '—',
                'when' => $claim->decided_at?->diffForHumans() ?? '',
            ]) }}</p>
            @if ($claim->decision_reason)
                <p class="text-muted">{{ $claim->decision_reason }}</p>
            @endif
        @endif
    </section>
@endsection
