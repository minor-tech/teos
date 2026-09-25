{{-- resources/views/home.blade.php --}}
{{-- Signed-in placeholder home until teacher features arrive. --}}
@extends('layouts.app')

@section('title', __('home.title'))

@section('content')
    <h1 class="teos-page-title">{{ __('home.greeting', ['name' => auth()->user()->name]) }}</h1>
    <p class="text-muted">{{ __('home.tagline') }}</p>
    @if ($school)
        <p>{{ trans_choice('home.colleagues', $colleagues, ['count' => $colleagues, 'school' => $school->name]) }}</p>
    @endif
    <x-empty-state :title="__('home.coming_soon')" />
@endsection
