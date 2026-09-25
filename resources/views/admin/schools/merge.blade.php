{{-- resources/views/admin/schools/merge.blade.php --}}
@extends('layouts.app')

@section('title', __('admin.merge.title', ['from' => $from->name, 'into' => $into->name]))

@section('content')
    <div class="teos-narrow">
        <h1 class="teos-page-title">{{ __('admin.merge.title', ['from' => $from->name, 'into' => $into->name]) }}</h1>
        <p>{{ __('admin.merge.intro', ['from' => $from->name, 'into' => $into->name]) }}</p>

        <section class="teos-section">
            <h2 class="teos-section-title">{{ __('admin.merge.moves') }}</h2>
            <ul>
                <li>{{ trans_choice('admin.merge.teachers', $preview['teachers'], ['count' => $preview['teachers']]) }}</li>
                <li>{{ trans_choice('admin.merge.school_admins', $preview['school_admins'], ['count' => $preview['school_admins']]) }}</li>
                <li>{{ trans_choice('admin.merge.waiting', $preview['waiting'], ['count' => $preview['waiting']]) }}</li>
                @foreach ($preview['records'] as $kind => $count)
                    <li>{{ trans_choice('admin.merge.records.'.$kind, $count, ['count' => $count]) }}</li>
                @endforeach
            </ul>
        </section>

        @if ($preview['warnings'] !== [])
            <x-alert type="warning">
                <strong>{{ __('admin.merge.warnings') }}</strong>
                <ul class="mb-0">
                    @foreach ($preview['warnings'] as $warning)
                        <li>{{ $warning }}</li>
                    @endforeach
                </ul>
            </x-alert>
        @endif

        @if ($preview['blockers'] !== [])
            <x-alert type="danger">
                <strong>{{ __('admin.merge.blocked') }}</strong>
                <ul class="mb-0">
                    @foreach ($preview['blockers'] as $blocker)
                        <li>{{ $blocker }}</li>
                    @endforeach
                </ul>
            </x-alert>
        @else
            <p class="text-muted small">{{ __('admin.merge.no_undo') }}</p>
            <x-safe-form :action="route('admin.schools.merge.store', [$from, $into])">
                <x-textarea name="reason" :label="__('admin.merge.reason')" maxlength="500" required />
                <div class="d-grid"><x-button variant="danger">{{ __('admin.merge.confirm') }}</x-button></div>
            </x-safe-form>
        @endif

        <div class="d-grid mt-3">
            <x-button variant="outline-secondary" :href="route('admin.schools.show', $into)">{{ __('admin.merge.back') }}</x-button>
        </div>
    </div>
@endsection
