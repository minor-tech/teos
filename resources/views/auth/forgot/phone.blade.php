{{-- resources/views/auth/forgot/phone.blade.php --}}
@extends('layouts.app')

@section('title', __('auth.reset.title'))

@section('content')
    <div class="teos-narrow">
        <h1 class="teos-page-title">{{ __('auth.reset.title') }}</h1>
        <p class="text-muted">{{ __('auth.reset.intro') }}</p>

        <x-safe-form :action="route('password.forgot.store')">
            <x-input
                name="phone"
                type="tel"
                :label="__('signup.phone')"
                inputmode="tel"
                autocomplete="tel"
                required
                autofocus
            />

            <div class="d-grid">
                <x-button>{{ __('auth.reset.send_code') }}</x-button>
            </div>
        </x-safe-form>

        <p class="mt-4 text-center">
            <a href="{{ route('login') }}">{{ __('auth.reset.back_to_login') }}</a>
        </p>
    </div>
@endsection
