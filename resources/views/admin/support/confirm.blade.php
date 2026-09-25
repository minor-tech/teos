{{-- resources/views/admin/support/confirm.blade.php --}}
@extends('layouts.app')

@section('title', __('admin.support.confirm_title', ['name' => $target->name]))

@section('content')
    <div class="teos-narrow">
        <h1 class="teos-page-title">{{ __('admin.support.confirm_title', ['name' => $target->name]) }}</h1>
        <x-alert type="warning">
            {{ __('admin.support.confirm_intro', ['name' => $target->name, 'school' => $target->school?->name ?? '—', 'minutes' => \App\Support\SupportMode::MINUTES]) }}
        </x-alert>

        <x-safe-form :action="route('admin.support.start', $target)">
            <x-textarea name="reason" :label="__('admin.support.reason')" :help="__('admin.support.reason_help')" maxlength="500" required />
            <div class="d-grid gap-2">
                <x-button>{{ __('admin.support.start', ['name' => $target->name]) }}</x-button>
                <x-button variant="outline-secondary" :href="$target->school ? route('admin.schools.show', $target->school) : route('admin.home')">{{ __('admin.support.back') }}</x-button>
            </div>
        </x-safe-form>
    </div>
@endsection
