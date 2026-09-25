{{-- resources/views/signup/join.blade.php --}}
{{-- Confirm before joining, so a mis-tap doesn't put a teacher in the wrong school. --}}
@extends('layouts.app')

@section('title', __('signup.confirm_title', ['school' => $school->name]))

@section('content')
    <div class="teos-narrow">
        <h1 class="teos-page-title">{{ __('signup.confirm_title', ['school' => $school->name]) }}</h1>
        <p class="text-muted mb-2">{{ collect([$school->sub_county, $school->county])->filter()->implode(' · ') }}</p>

        @if ($managed)
            <x-alert type="warning">{{ __('signup.school_managed') }}</x-alert>
        @else
            <p>{{ trans_choice('signup.confirm_colleagues', $colleagues, ['count' => $colleagues]) }}</p>

            <x-safe-form :action="route('signup.school.join')">
                <input type="hidden" name="school_id" value="{{ $school->id }}">
                <div class="d-grid">
                    <x-button>{{ __('signup.confirm_yes') }}</x-button>
                </div>
            </x-safe-form>
        @endif

        <div class="d-grid mt-3">
            <x-button variant="outline-secondary" :href="url()->previous() !== url()->current() ? url()->previous() : route('signup.school')">
                {{ __('signup.confirm_back') }}
            </x-button>
        </div>
    </div>
@endsection
