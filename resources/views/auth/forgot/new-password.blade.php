{{-- resources/views/auth/forgot/new-password.blade.php --}}
@extends('layouts.auth')

@section('title', __('auth.reset.new_title'))

@section('content')
    <div>
        <h1 class="teos-auth-title">{{ __('auth.reset.new_title') }}</h1>

        <x-safe-form :action="route('password.forgot.update')">
            <x-input
                name="password"
                type="password"
                :label="__('auth.change_password.password')"
                :help="__('auth.change_password.password_help')"
                autocomplete="new-password"
                revealable
                required
                autofocus
            />

            <div class="d-grid">
                <x-button>{{ __('auth.reset.save') }}</x-button>
            </div>
        </x-safe-form>
    </div>
@endsection
