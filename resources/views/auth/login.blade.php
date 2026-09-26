{{-- resources/views/auth/login.blade.php --}}
@extends('layouts.auth')

@section('title', __('auth.login.submit'))

@section('content')
    <h1 class="teos-auth-title">{{ __('auth.login.title') }}</h1>
    <p class="teos-auth-lead">{{ __('auth.login.intro') }}</p>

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
            revealable
            required
        />

        <div class="teos-auth-row">
            <x-checkbox name="remember" :label="__('auth.login.remember')" :checked="true" />
            <a href="{{ route('password.forgot') }}" class="teos-auth-link">{{ __('auth.reset.link') }}</a>
        </div>

        <div class="d-grid gap-3">
            <x-button size="lg">{{ __('auth.login.submit') }}</x-button>
            <x-button size="lg" variant="outline-secondary" :href="route('signup')">{{ __('signup.create_account') }}</x-button>
        </div>
    </x-safe-form>
@endsection
