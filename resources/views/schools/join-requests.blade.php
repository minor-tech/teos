{{-- resources/views/schools/join-requests.blade.php --}}
{{-- The school admin's first screen: teachers asking to join this school (own school only). --}}
@extends('layouts.app')

@section('title', __('schools.join.requests_title'))

@section('content')
    <h1 class="teos-page-title">{{ __('schools.join.requests_title') }}</h1>

    @forelse ($joinRequests as $joinRequest)
        <div class="card mb-3">
            <div class="card-body">
                <p class="fw-semibold mb-1">{{ $joinRequest->user->name }}</p>
                <p class="text-muted small mb-2">
                    {{ $joinRequest->user->phone_display }}
                    @if ($joinRequest->user->tsc_number) · {{ __('schools.join.tsc', ['number' => $joinRequest->user->tsc_number]) }} @endif
                    · {{ __('schools.join.asked', ['when' => $joinRequest->created_at->diffForHumans()]) }}
                </p>

                <div class="d-flex flex-wrap gap-2 mb-3">
                    <x-button variant="outline-primary" size="sm" :href="'tel:'.$joinRequest->user->phone">{{ __('schools.join.call') }}</x-button>
                </div>

                <x-safe-form :action="route('school.join-requests.approve', $joinRequest->id)" class="mb-3">
                    <div class="d-grid"><x-button variant="success">{{ __('schools.join.approve') }}</x-button></div>
                </x-safe-form>

                <x-safe-form :action="route('school.join-requests.decline', $joinRequest->id)">
                    <x-textarea name="reason" :id="'reason-'.$joinRequest->id" :label="__('schools.join.reason')" rows="2" maxlength="500" required />
                    <div class="d-grid"><x-button variant="outline-secondary">{{ __('schools.join.decline') }}</x-button></div>
                </x-safe-form>
            </div>
        </div>
    @empty
        <x-empty-state :title="__('schools.join.no_requests')" />
    @endforelse

    <div class="mt-3">{{ $joinRequests->onEachSide(1)->links() }}</div>
@endsection
