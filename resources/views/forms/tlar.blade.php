{{-- resources/views/forms/tlar.blade.php --}}
{{-- The TLAR for a class and week: each day's lessons from the timetable (learning area, time, teacher); the class
     secretary's columns when the school keeps them in TEOS; the deputy head's totals; print. --}}
@extends('layouts.app')

@section('title', __('tlar.title'))

@section('content')
    <x-page-header :title="__('tlar.title')" :back="route('forms.index')" :back-label="__('forms.title')" :description="__('tlar.intro')" />
    <p class="small"><span class="teos-template-badge">{{ $templateLabel }}</span></p>

    @if ($classes->isEmpty() || $week === null)
        <x-empty-state icon="timetable" :title="__('tlar.no_classes')" :text="__('tlar.no_classes_help')" />
    @else
        @php
            $class = $week['class'];
            $params = fn (string $date) => ['class' => $class->id, 'week' => $date];
            $enabled = (bool) $school?->tlar_entries_enabled;
        @endphp
        <form method="GET" action="{{ route('forms.tlar') }}" class="mb-2">
            <input type="hidden" name="week" value="{{ $week['monday']->toDateString() }}">
            <x-select name="class" :label="__('tlar.class')" :options="$classes->mapWithKeys(fn ($option) => [$option->id => $option->name])->all()" :selected="$class->id" data-teos-submit-on-change />
        </form>

        <nav class="teos-week-nav" aria-label="{{ __('tlar.week_of', ['date' => $week['monday']->translatedFormat('j M Y')]) }}">
            <a class="btn btn-outline-secondary btn-sm" href="{{ route('forms.tlar', $params($week['monday']->copy()->subWeek()->toDateString())) }}"><x-icon name="back" :size="16" /><span class="visually-hidden">{{ __('tlar.previous') }}</span></a>
            <span class="text-center">
                <strong>{{ __('tlar.week_of', ['date' => $week['monday']->translatedFormat('j M Y')]) }}</strong>
                @if ($week['term'] && $week['week'])
                    <span class="d-block small text-muted">{{ __('tlar.week_line', ['term' => __('forms.term_name', ['number' => $week['term']->number, 'year' => $week['monday']->year]), 'week' => $week['week']]) }}</span>
                @endif
            </span>
            <a class="btn btn-outline-secondary btn-sm" href="{{ route('forms.tlar', $params($week['monday']->copy()->addWeek()->toDateString())) }}"><x-icon name="next" :size="16" /><span class="visually-hidden">{{ __('tlar.next') }}</span></a>
        </nav>

        @if ($week['grid'] === [])
            <x-alert type="info">{{ __('tlar.no_timetable') }}</x-alert>
        @else
            <x-safe-form :action="route('forms.tlar.save', $class)" method="PUT">
                <input type="hidden" name="week" value="{{ $week['monday']->toDateString() }}">
                @foreach ($week['days'] as $dayNumber => $date)
                    @continue(! isset($week['grid'][$dayNumber]))
                    <section class="teos-card mb-3" aria-labelledby="day-{{ $dayNumber }}">
                        <h2 id="day-{{ $dayNumber }}" class="teos-card-title mb-2">{{ $date->translatedFormat('l j M') }}</h2>
                        <ul class="teos-tlar-lessons">
                            @foreach (collect($week['grid'][$dayNumber])->sortKeys() as $lesson => $cell)
                                @php $key = $date->toDateString().'|'.$lesson; $entry = $cell['entry']; @endphp
                                <li>
                                    <div class="teos-tlar-lesson-head">
                                        <span class="teos-num text-muted">{{ $lesson }} · {{ $week['lessons'][$lesson]['starts'] ?? '' }}–{{ $week['lessons'][$lesson]['ends'] ?? '' }}</span>
                                        <strong>{{ $cell['area'] }}</strong>
                                        <span class="small text-muted">{{ $cell['teacher'] }}</span>
                                    </div>
                                    @if ($enabled && ! $date->isAfter(now()))
                                        <div class="teos-tlar-inputs">
                                            <x-select :name="'entries['.$key.'][taught]'" :id="'t-'.$dayNumber.'-'.$lesson" :label="__('tlar.taught')" :options="['1' => __('tlar.yes'), '0' => __('tlar.no')]" :placeholder="__('tlar.blank')" :selected="$entry?->taught === null ? null : ($entry->taught ? '1' : '0')" />
                                            <x-input :name="'entries['.$key.'][time_in]'" :id="'i-'.$dayNumber.'-'.$lesson" type="time" :label="__('tlar.time_in')" :value="$entry?->time_in" />
                                            <x-input :name="'entries['.$key.'][time_out]'" :id="'o-'.$dayNumber.'-'.$lesson" type="time" :label="__('tlar.time_out')" :value="$entry?->time_out" />
                                            <x-select :name="'entries['.$key.'][assignment_given]'" :id="'a-'.$dayNumber.'-'.$lesson" :label="__('tlar.assignment')" :options="['1' => __('tlar.yes'), '0' => __('tlar.no')]" :placeholder="__('tlar.blank')" :selected="$entry?->assignment_given === null ? ($cell['assignment'] ? '1' : null) : ($entry->assignment_given ? '1' : '0')" />
                                        </div>
                                    @elseif ($cell['assignment'])
                                        <span class="small">{{ __('tlar.assignment') }}: {{ __('tlar.yes') }}</span>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endforeach
                @if ($enabled)
                    <div class="teos-sticky-actions d-grid"><x-button>{{ __('tlar.save') }}</x-button></div>
                @endif
            </x-safe-form>

            <section class="teos-card mb-3" aria-labelledby="totals-title">
                <h2 id="totals-title" class="teos-card-title mb-2">{{ __('tlar.totals') }}</h2>
                <dl class="teos-facts-list">
                    <dt>{{ __('tlar.scheduled') }}</dt><dd class="teos-num">{{ $week['totals']['scheduled'] }}</dd>
                    <dt>{{ __('tlar.taught_total') }}</dt><dd class="teos-num">{{ $week['totals']['recorded'] ? $week['totals']['taught'] : '—' }}</dd>
                    <dt>{{ __('tlar.not_taught') }}</dt><dd class="teos-num">{{ $week['totals']['recorded'] ? $week['totals']['not_taught'] : '—' }}</dd>
                    <dt>{{ __('tlar.not_recorded') }}</dt><dd class="teos-num">{{ $week['totals']['scheduled'] - $week['totals']['recorded'] }}</dd>
                </dl>
            </section>

            <div class="d-grid mb-3"><x-button variant="outline-secondary" :href="route('forms.tlar.print', $params($week['monday']->toDateString()))"><x-icon name="print" :size="18" />{{ __('tlar.print') }}</x-button></div>
        @endif

        <section class="teos-card" aria-labelledby="entries-title">
            <h2 id="entries-title" class="teos-card-title mb-1">{{ __('tlar.entries_title') }}</h2>
            <p class="small mb-2">{{ $enabled ? __('tlar.entries_on') : __('tlar.entries_off') }} {{ __('tlar.homework_note') }}</p>
            @if ($canSwitch)
                <x-safe-form :action="route('forms.tlar.settings')" method="PUT">
                    <input type="hidden" name="enabled" value="{{ $enabled ? '0' : '1' }}">
                    <x-button variant="outline-primary" size="sm">{{ $enabled ? __('tlar.switch_off') : __('tlar.switch_on') }}</x-button>
                </x-safe-form>
            @endif
        </section>
    @endif
@endsection
