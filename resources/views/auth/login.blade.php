{{-- resources/views/auth/login.blade.php --}}
@extends('layouts.app')

@section('title', __('auth.login.title'))

@section('content')
    <div class="teos-narrow">
        <h1 class="teos-page-title">{{ __('auth.login.title') }}</h1>

        <x-safe-form :action="route('login.store')">
            <x-input
                name="login"
                :label="__('auth.login.login')"
                :help="__('auth.login.login_help')"
                autocomplete="username"
                autocapitalize="none"
                required
                autofocus
            />
            <x-input
                name="password"
                type="password"
                :label="__('auth.login.password')"
                autocomplete="current-password"
                required
            />
            <x-checkbox name="remember" :label="__('auth.login.remember')" :checked="true" />

            <p class="mb-3"><a href="{{ route('password.forgot') }}">{{ __('auth.reset.link') }}</a></p>

            <div class="d-grid">
                <x-button>{{ __('auth.login.submit') }}</x-button>
            </div>
        </x-safe-form>

        <p class="mt-4 text-center">
            <a href="{{ route('signup') }}">{{ __('signup.create_account') }}</a>
        </p>

        <p class="mt-3 text-center small">
            <a href="{{ route('legal.terms') }}">{{ __('legal.terms_link') }}</a> ·
            <a href="{{ route('legal.privacy') }}">{{ __('legal.privacy_link') }}</a>
        </p>
    </div>
@endsection
