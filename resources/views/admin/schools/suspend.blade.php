{{-- resources/views/admin/schools/suspend.blade.php --}}
@extends('layouts.app')

@section('title', __('admin.schools.suspend_title', ['school' => $school->name]))

@section('content')
    <div class="teos-narrow">
        <h1 class="teos-page-title">{{ __('admin.schools.suspend_title', ['school' => $school->name]) }}</h1>

        <x-alert type="warning">{{ trans_choice('admin.schools.suspend_warning', $teachers, ['count' => $teachers]) }}</x-alert>

        <x-safe-form :action="route('admin.schools.suspend', $school)">
            <x-textarea name="reason" :label="__('admin.schools.reason')" :help="__('admin.schools.reason_help')" maxlength="500" required />
            <div class="d-grid gap-2">
                <x-button variant="danger">{{ __('admin.schools.suspend_confirm') }}</x-button>
                <x-button variant="outline-secondary" :href="route('admin.schools.show', $school)">{{ __('admin.schools.back') }}</x-button>
            </div>
        </x-safe-form>
    </div>
@endsection
