{{-- resources/views/home.blade.php --}}
{{-- Placeholder home until teacher features arrive. --}}
@extends('layouts.app')

@section('title', __('home.title'))

@section('content')
    <h1 class="teos-page-title">{{ __('home.tagline') }}</h1>
    <x-empty-state :title="__('home.coming_soon')" />
@endsection
