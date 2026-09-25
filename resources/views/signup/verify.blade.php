{{-- resources/views/signup/verify.blade.php --}}
@extends('layouts.app')

@section('title', __('signup.verify_title'))

@section('content')
    <div class="teos-narrow">
        <h1 class="teos-page-title">{{ __('signup.verify_title') }}</h1>
        <p class="text-muted">
            {{ __('signup.verify_intro', ['phone' => $signup->phone_display, 'minutes' => config('teos.signup.code_minutes')]) }}
        </p>

        <x-safe-form :action="route('signup.verify.check')">
            <x-input
                name="code"
                :label="__('signup.code')"
                inputmode="numeric"
                autocomplete="one-time-code"
                maxlength="6"
                pattern="[0-9]*"
                required
                autofocus
            />

            <div class="d-grid">
                <x-button>{{ __('signup.verify_submit') }}</x-button>
            </div>
        </x-safe-form>

        <x-safe-form :action="route('signup.verify.resend')" class="mt-3">
            <div class="d-grid">
                <x-button variant="outline-primary">{{ __('signup.resend') }}</x-button>
            </div>
        </x-safe-form>

        <p class="mt-4 text-center">
            <a href="{{ route('signup') }}">{{ __('signup.wrong_number') }}</a>
        </p>
</div>
@endsection
