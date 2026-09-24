{{-- resources/views/errors/419.blade.php --}}
@extends('errors.layout')

@section('code', '419')
@section('title', __('errors.419.title'))
@section('message', __('errors.419.message'))

@section('actions')
    <a href="{{ url()->previous() }}" class="btn btn-outline-primary">{{ __('errors.go_back') }}</a>
@endsection
