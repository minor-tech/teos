{{-- resources/views/assessments/settings.blade.php --}}
{{-- The school's marks-to-level mapping and positions. SAMPLE until the school saves its own. --}}
@extends('layouts.app')

@section('title', __('assessments.settings.title'))

@section('content')
    <div class="teos-narrow">
        <p class="mb-1"><a href="{{ route('assessments.index') }}">{{ __('assessments.back') }}</a></p>
        <h1 class="teos-page-title">{{ __('assessments.settings.title') }}</h1>

        @if ($mapping->isSample)
            <x-alert type="warning">{{ __('assessments.settings.sample') }}</x-alert>
        @endif

        @if ($canEdit)
            <x-safe-form :action="route('assessments.settings.update')" method="PUT">
                <p class="small text-muted">{{ __('assessments.settings.intro') }}</p>
                @foreach (['EE', 'ME', 'AE'] as $code)
                    <x-input :name="'levels['.$code.']'" type="number" inputmode="numeric" min="1" max="100" :label="__('assessments.settings.from', ['level' => \App\Enums\Level::from($code)->label(), 'code' => $code])" :value="$mapping->minimums[$code] ?? ''" required />
                @endforeach
                <p class="small">{{ __('assessments.settings.below', ['min' => $mapping->minimums['AE'] ?? 0]) }}</p>
                <x-checkbox name="show_positions" :label="__('assessments.settings.positions')" :checked="$mapping->showPositions" />
                <p class="small text-muted">{{ __('assessments.settings.positions_help') }}</p>
                <div class="d-grid"><x-button>{{ __('assessments.settings.save') }}</x-button></div>
            </x-safe-form>
        @else
            <ul class="list-unstyled">
                @foreach ($mapping->minimums as $code => $min)
                    <li><strong>{{ $code }}</strong> {{ __('assessments.settings.from_short', ['min' => $min]) }}</li>
                @endforeach
            </ul>
            <p class="small text-muted">{{ __('assessments.settings.view_only') }}</p>
        @endif
    </div>
@endsection
