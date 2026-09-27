{{-- resources/views/assessments/settings.blade.php --}}
{{-- The school's marks-to-level mapping and positions. SAMPLE until the school saves its own. --}}
@extends('layouts.app')

@section('title', __('assessments.settings.title'))

@section('content')
    <div class="teos-narrow">
        <x-page-header :title="__('assessments.settings.title')" :back="route('assessments.index')" :back-label="__('assessments.back')" />
        @php
            $schoolGrades = \App\Support\SchoolGrades::for(auth()->user()->school);
            $scale = \App\Support\Assessment\LevelScale::named('four');
        @endphp
        <section class="teos-card mb-4" aria-labelledby="scale-title">
            <h2 id="scale-title" class="teos-card-title mb-2">{{ __('assessments.scale.title') }}</h2>
            <ul class="list-unstyled mb-2">
                @foreach ($scale->levels as $level)
                    <li class="d-flex align-items-center gap-2 mb-1">
                        <span class="teos-level teos-level-{{ strtolower($level->value) }}">{{ $level->value }}</span>
                        <span><strong>{{ \App\Support\Assessment\LevelScale::number($level) }}</strong> · {{ $level->label() }}</span>
                    </li>
                @endforeach
            </ul>
            @foreach (\App\Enums\GradeBand::cases() as $band)
                @php $inBand = array_values(array_filter($schoolGrades, fn ($grade) => $grade->band() === $band)); @endphp
                @continue($inBand === [])
                <p class="small mb-1">{{ __('assessments.scale.band_line', ['band' => $band->label(), 'grades' => implode(', ', array_map(fn ($grade) => $grade->label(), $inBand)), 'scale' => __('assessments.scale.four')]) }}</p>
            @endforeach
            <p class="small text-muted mb-0">{{ __('assessments.scale.source', ['document' => $scale->source['document'], 'section' => $scale->source['section'], 'page' => $scale->source['page']]) }}</p>
            @if (collect($schoolGrades)->contains(fn ($grade) => $grade->band() === \App\Enums\GradeBand::JuniorSchool))
                <p class="small text-muted mb-0 mt-1">{{ __('assessments.scale.junior_note') }}</p>
            @endif
        </section>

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
