{{-- resources/views/grades/edit.blade.php --}}
{{-- The grades the school uses (PP1 to Grade 9, grouped by level), and the grades this teacher teaches. --}}
@extends('layouts.app')

@section('title', __('grades.title'))

@section('content')
    <div class="teos-narrow">
        <x-page-header :title="__('grades.title')" :description="__('grades.intro')" />

        <section class="teos-section" aria-labelledby="school-grades-title">
            <h2 id="school-grades-title" class="teos-section-title">{{ __('grades.school_title') }}</h2>
            @if ($canEdit)
                <x-safe-form :action="route('grades.update')" method="PUT" class="teos-card">
                    <x-field-error for="grades" class="d-block mb-2" />
                    @foreach ($bands as $band)
                        <fieldset class="mb-3">
                            <legend class="teos-label mb-1">{{ $band->label() }}</legend>
                            <div class="teos-chip-checks">
                                @foreach ($band->grades() as $grade)
                                    <input type="checkbox" class="btn-check" name="grades[]" id="school-grade-{{ $grade->value }}" value="{{ $grade->value }}" @checked(in_array($grade, $schoolGrades, true))>
                                    <label class="btn btn-sm btn-outline-primary" for="school-grade-{{ $grade->value }}">{{ $grade->label() }}</label>
                                @endforeach
                            </div>
                        </fieldset>
                    @endforeach
                    <p class="small text-muted">{{ __('grades.school_help') }}</p>
                    <div class="d-grid"><x-button>{{ __('grades.save') }}</x-button></div>
                </x-safe-form>
            @else
                <p class="teos-card mb-0">{{ implode(', ', array_map(fn ($grade) => $grade->label(), $schoolGrades)) }}</p>
                <p class="small text-muted mt-2">{{ __('grades.view_only') }}</p>
            @endif
        </section>

        <section class="teos-section" aria-labelledby="my-grades-title">
            <h2 id="my-grades-title" class="teos-section-title">{{ __('grades.mine_title') }}</h2>
            <x-safe-form :action="route('grades.mine.update')" method="PUT" class="teos-card">
                <x-field-error for="grades" class="d-block mb-2" />
                <div class="teos-chip-checks mb-3">
                    @foreach ($schoolGrades as $grade)
                        <input type="checkbox" class="btn-check" name="grades[]" id="my-grade-{{ $grade->value }}" value="{{ $grade->value }}" @checked(in_array($grade->value, $chosen, true))>
                        <label class="btn btn-sm btn-outline-primary" for="my-grade-{{ $grade->value }}">{{ $grade->label() }}</label>
                    @endforeach
                </div>
                <p class="small text-muted">{{ __('grades.mine_help', ['grades' => implode(', ', array_map(fn ($grade) => $grade->label(), $myGrades))]) }}</p>
                <div class="d-grid"><x-button variant="outline-primary">{{ __('grades.save_mine') }}</x-button></div>
            </x-safe-form>
        </section>
    </div>
@endsection
