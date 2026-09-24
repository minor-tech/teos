{{-- resources/views/auth/change-password.blade.php --}}
@extends('layouts.app')

@section('title', __('auth.change_password.title'))

@section('content')
    <div class="teos-narrow">
        <h1 class="teos-page-title">{{ __('auth.change_password.title') }}</h1>

        @if ($mustChange)
            <x-alert type="warning">{{ __('auth.must_change_password') }}</x-alert>
        @endif

        <x-safe-form :action="route('password.change.update')" method="PUT">
            <x-input
                name="current_password"
                type="password"
                :label="__('auth.change_password.current_password')"
                autocomplete="current-password"
                required
            />
            <x-input
                name="password"
                type="password"
                :label="__('auth.change_password.password')"
                :help="__('auth.change_password.password_help')"
                autocomplete="new-password"
                required
            />
            <x-input
                name="password_confirmation"
                type="password"
                :label="__('auth.change_password.password_confirmation')"
                autocomplete="new-password"
                required
            />

            <div class="d-grid">
                <x-button>{{ __('auth.change_password.submit') }}</x-button>
            </div>
        </x-safe-form>
    </div>
@endsection
