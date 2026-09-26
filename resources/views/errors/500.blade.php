{{-- resources/views/errors/500.blade.php --}}
@extends('errors.layout')

@section('code', '500')
@section('icon', 'warning')
@section('title', __('errors.500.title'))
@section('message', __('errors.500.message'))
