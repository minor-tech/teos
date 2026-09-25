{{-- resources/views/auth/forgot/code.blade.php --}}
{{-- Looks the same whether or not the number has an account. --}}
@extends('layouts.app')

@section('title', __('signup.verify_title'))

@section('content')
    <div class="teos-narrow">
        <h1 class="teos-page-title">{{ __('signup.verify_title') }}</h1>
        <p class="text-muted">
            {{ __('auth.reset.code_intro', ['phone' => $reset->phone_display, 'minutes' => config('teos.signup.code_minutes')]) }}
        </p>

        <x-safe-form :action="route('password.forgot.verify.check')">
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

        <x-safe-form :action="route('password.forgot.verify.resend')" class="mt-3">
            <div class="d-grid">
                <x-button variant="outline-primary">{{ __('signup.resend') }}</x-button>
            </div>
        </x-safe-form>

        <p class="mt-4 text-center">
            <a href="{{ route('password.forgot') }}">{{ __('signup.wrong_number') }}</a>
        </p>
    </div>
@endsection
