{{-- resources/views/schools/waiting.blade.php --}}
{{-- The only screen a teacher waiting for (or declined by) a school admin can reach. --}}
@extends('layouts.app')

@section('title', __('schools.join.waiting_title'))

@section('content')
    <div class="teos-narrow">
        @if ($joinRequest?->status === \App\Enums\JoinRequestStatus::Declined)
            <h1 class="teos-page-title">{{ __('schools.join.declined_title') }}</h1>
            <x-alert type="warning">
                {{ __('schools.join.declined', ['school' => $joinRequest->school->name, 'reason' => $joinRequest->decision_reason]) }}
            </x-alert>
            <div class="d-grid">
                <x-button :href="route('school.choose')">{{ __('schools.join.choose_another') }}</x-button>
            </div>
        @else
            <h1 class="teos-page-title">{{ __('schools.join.waiting_title') }}</h1>
            <x-empty-state :title="__('schools.join.waiting', ['school' => $joinRequest?->school->name ?? ''])" />
        @endif
    </div>
@endsection
