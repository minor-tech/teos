{{-- resources/views/signup/start.blade.php --}}
{{-- Sign-up step 1 of 3: details. Then the phone code, then the school. --}}
@extends('layouts.auth')

@section('title', __('signup.title'))

@section('content')
    @include('signup.partials.steps', ['current' => 1])

    <h1 class="teos-auth-title">{{ __('signup.title') }}</h1>
    <p class="teos-auth-lead">{{ __('signup.intro') }}</p>

    <x-safe-form :action="route('signup.store')">
        <x-input name="name" :label="__('signup.name')" autocomplete="name" autocapitalize="words" required autofocus />
        <x-input
            name="phone"
            type="tel"
            :label="__('signup.phone')"
            :help="__('signup.phone_help')"
            inputmode="tel"
            autocomplete="tel"
            placeholder="0712345678"
            required
        />
        <x-input
            name="tsc_number"
            :label="__('signup.tsc_number')"
            :help="__('signup.tsc_number_help')"
            inputmode="numeric"
            maxlength="10"
        />
        <x-input
            name="password"
            type="password"
            :label="__('signup.password')"
            :help="__('signup.password_help')"
            autocomplete="new-password"
            revealable
            required
        />

        @include('legal.partials.agree-checkbox')

        <div class="d-grid">
            <x-button size="lg">{{ __('signup.submit') }}</x-button>
        </div>
    </x-safe-form>

    <p class="teos-auth-switch">
        {{ __('signup.have_account') }} <a href="{{ route('login') }}">{{ __('signup.sign_in') }}</a>
    </p>
@endsection
