{{-- resources/views/forms/tlar-print.blade.php --}}
{{-- One week of the TLAR on A4: school, class, year, term and week; each day's lessons with learning area, time and
     teacher; the class secretary's columns (filled from TEOS or blank for writing); the deputy head's totals. --}}
@extends('layouts.print')

@section('title', __('tlar.title').' · '.$week['class']->name)
@section('body_class', 'is-portrait')

@section('content')
    <div class="teos-no-print d-flex flex-wrap gap-2 mb-3">
        <a href="{{ route('forms.tlar', ['class' => $week['class']->id, 'week' => $week['monday']->toDateString()]) }}" class="btn btn-outline-secondary btn-sm">{{ __('ui.back') }}</a>
        <button type="button" class="btn btn-primary btn-sm" data-teos-print>{{ __('forms.print') }}</button>
    </div>

    <section class="teos-form-sheet">
        <header class="teos-form-title">
            <p class="teos-form-school">{{ $school?->name }}</p>
            <h1>{{ __('tlar.title') }} ({{ __('tlar.short') }})</h1>
            <p class="teos-form-kind">{{ \App\Support\Forms\FormRender::templateLabel(\App\Support\Forms\FormCatalog::TLAR) }}</p>
        </header>

        <dl class="teos-form-fields">
            <dt>{{ __('forms.fields.class_name') }}</dt><dd>{{ $week['class']->name }}</dd>
            <dt>{{ __('forms.fields.year') }}</dt><dd>{{ $week['monday']->year }}</dd>
            <dt>{{ __('forms.fields.term') }}</dt><dd>{{ $week['term'] ? __('forms.term_name', ['number' => $week['term']->number, 'year' => $week['monday']->year]) : '' }}</dd>
            <dt>{{ __('forms.fields.week') }}</dt><dd>{{ $week['week'] }} ({{ $week['monday']->translatedFormat('j M') }} – {{ $week['monday']->copy()->addDays(4)->translatedFormat('j M Y') }})</dd>
        </dl>

        <table class="teos-form-table">
            <thead>
                <tr>
                    <th scope="col">{{ __('tlar.day') }}</th>
                    <th scope="col">{{ __('tlar.lesson') }}</th>
                    <th scope="col">{{ __('tlar.learning_area') }}</th>
                    <th scope="col">{{ __('tlar.teacher') }}</th>
                    <th scope="col">{{ __('tlar.time_in') }}</th>
                    <th scope="col">{{ __('tlar.time_out') }}</th>
                    <th scope="col">{{ __('tlar.assignment') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($week['days'] as $dayNumber => $date)
                    @foreach (collect($week['grid'][$dayNumber] ?? [])->sortKeys() as $lesson => $cell)
                        <tr>
                            <td>{{ $loop->first ? $date->translatedFormat('D j M') : '' }}</td>
                            <td>{{ $lesson }} · {{ $week['lessons'][$lesson]['starts'] ?? '' }}–{{ $week['lessons'][$lesson]['ends'] ?? '' }}</td>
                            <td>{{ $cell['area'] }}</td>
                            <td>{{ $cell['teacher'] }}</td>
                            <td>{{ $entries ? $cell['entry']?->time_in : '' }}</td>
                            <td>{{ $entries ? $cell['entry']?->time_out : '' }}</td>
                            <td>{{ $cell['entry']?->assignment_given === null ? ($cell['assignment'] ? __('tlar.yes') : '') : ($cell['entry']->assignment_given ? __('tlar.yes') : __('tlar.no')) }}</td>
                        </tr>
                    @endforeach
                @endforeach
            </tbody>
        </table>

        <div class="teos-form-block">
            <h2 class="teos-form-heading">{{ __('tlar.totals') }}</h2>
            <dl class="teos-form-fields">
                <dt>{{ __('tlar.scheduled') }}</dt><dd>{{ $week['totals']['scheduled'] }}</dd>
                <dt>{{ __('tlar.taught_total') }}</dt><dd>{{ $week['totals']['recorded'] ? $week['totals']['taught'] : '' }}</dd>
                <dt>{{ __('tlar.not_taught') }}</dt><dd>{{ $week['totals']['recorded'] ? $week['totals']['not_taught'] : '' }}</dd>
            </dl>
        </div>

        <div class="teos-form-signatures">
            <p><span class="teos-form-line"></span>{{ __('tlar.secretary_sign') }}</p>
            <p><span class="teos-form-line"></span>{{ __('tlar.deputy_sign') }}</p>
        </div>
    </section>
@endsection
