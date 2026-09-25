{{-- resources/views/legal/accept.blade.php --}}
@extends('layouts.app')

@section('title', __('legal.accept_title'))

@section('content')
    <div class="teos-narrow">
        <h1 class="teos-page-title">{{ __('legal.accept_title') }}</h1>
        <p class="text-muted">{{ __('legal.accept_intro') }}</p>

        <x-safe-form :action="route('legal.accept.store')">
            @include('legal.partials.agree-checkbox')

            <div class="d-grid">
                <x-button>{{ __('legal.accept_submit') }}</x-button>
            </div>
        </x-safe-form>
    </div>
@endsection
