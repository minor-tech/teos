{{-- resources/views/scans/show.blade.php --}}
{{-- "Reading…" (checks every few seconds), then the review of what was read; or what went wrong, with a way on. --}}
@extends('layouts.app')

@section('title', __('scans.kind.'.$scan->kind->value))

@section('content')
    @include('scans.partials.test-mode')
    @if ($scan->status->inProgress())
        <div class="teos-narrow" data-teos-scan-poll="{{ route('scans.status', $scan) }}">
            <x-page-header :title="__('scans.reading_title')" />
            <x-loading :label="__('scans.reading')" />
            <p class="text-muted">{{ __('scans.reading_help') }}</p>
            @if ($scan->error)
                <p class="small">{{ $scan->error }}</p>
            @endif
            <x-safe-form :action="route('scans.destroy', $scan)" method="DELETE" class="mt-3">
                <div class="d-grid"><x-button variant="outline-secondary">{{ __('scans.cancel') }}</x-button></div>
            </x-safe-form>
        </div>
    @elseif ($scan->status === \App\Enums\ScanStatus::Failed)
        <div class="teos-narrow">
            <h1 class="teos-page-title">{{ __('scans.failed_title') }}</h1>
            <x-alert type="warning">{{ $scan->error ?: __('scans.errors.failed') }}</x-alert>
            <div class="d-grid gap-2">
                @if ($scan->hasImages())
                    <x-safe-form :action="route('scans.retry', $scan)">
                        <x-field-error for="scan" class="d-block mb-2" />
                        <div class="d-grid"><x-button>{{ __('scans.retry') }}</x-button></div>
                    </x-safe-form>
                @endif
                <x-button
                    variant="outline-primary"
                    :href="$scan->kind === \App\Enums\ScanKind::Register
                        ? route('attendance.show', array_filter(['class' => $scan->contextValue('class_id'), 'area' => $scan->contextValue('area_id'), 'date' => $scan->contextValue('date')]))
                        : route('learners.import', ['via' => 'paste', 'class' => $scan->contextValue('class_id')])"
                >{{ __('scans.instead.'.$scan->kind->value) }}</x-button>
                <x-button variant="outline-primary" :href="route('scans.create', array_filter(['kind' => $scan->kind->value, 'class' => $scan->contextValue('class_id'), 'area' => $scan->contextValue('area_id'), 'date' => $scan->contextValue('date')]))">{{ __('scans.new_photo') }}</x-button>
            </div>
            <x-safe-form :action="route('scans.destroy', $scan)" method="DELETE" class="mt-2">
                <div class="d-grid"><x-button variant="outline-secondary">{{ __('scans.cancel') }}</x-button></div>
            </x-safe-form>
        </div>
    @elseif ($scan->status === \App\Enums\ScanStatus::Ready)
        @include('scans.partials.review-'.str_replace('_', '-', $scan->kind->value))
    @else
        <div class="teos-narrow">
            <h1 class="teos-page-title">{{ __('scans.kind.'.$scan->kind->value) }}</h1>
            <x-empty-state :title="$scan->status->label()">
                <div class="d-grid"><x-button variant="outline-primary" :href="route('scans.index')">{{ __('scans.my_scans') }}</x-button></div>
            </x-empty-state>
        </div>
    @endif
@endsection
