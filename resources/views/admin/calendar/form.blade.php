{{-- resources/views/admin/calendar/form.blade.php --}}
{{-- One year and its three terms on one form. --}}
@extends('layouts.app')

@php
    $terms = $year?->terms->keyBy('number');
    $date = fn ($term, $field) => $term?->{$field}?->format('Y-m-d');
@endphp

@section('title', $year ? __('calendar.edit_title', ['year' => $year->year]) : __('calendar.add_year'))

@section('content')
    <div class="teos-narrow">
        <x-page-header :title="$year ? __('calendar.edit_title', ['year' => $year->year]) : __('calendar.add_year')" />
        <x-safe-form :action="$year ? route('admin.calendar.update', $year) : route('admin.calendar.store')" :method="$year ? 'PUT' : 'POST'">
            <x-input name="year" type="number" inputmode="numeric" :label="__('calendar.year')" :value="$year?->year ?? now()->year + 1" min="2020" max="2100" required />

            @foreach ([1, 2, 3] as $n)
                @php
                    $term = $terms?->get($n);
                @endphp
                <fieldset class="teos-section">
                    <legend class="teos-section-title">{{ __('calendar.term', ['number' => $n]) }}</legend>
                    <div class="row g-2">
                        <div class="col-6"><x-input :name="'terms['.$n.'][starts_on]'" type="date" :label="__('calendar.starts_on')" :value="$date($term, 'starts_on')" required /></div>
                        <div class="col-6"><x-input :name="'terms['.$n.'][ends_on]'" type="date" :label="__('calendar.ends_on')" :value="$date($term, 'ends_on')" required /></div>
                        <div class="col-6"><x-input :name="'terms['.$n.'][half_term_starts_on]'" type="date" :label="__('calendar.half_term_starts_on')" :value="$date($term, 'half_term_starts_on')" /></div>
                        <div class="col-6"><x-input :name="'terms['.$n.'][half_term_ends_on]'" type="date" :label="__('calendar.half_term_ends_on')" :value="$date($term, 'half_term_ends_on')" /></div>
                    </div>
                </fieldset>
            @endforeach

            <div class="d-grid gap-2">
                <x-button>{{ __('calendar.save') }}</x-button>
                <x-button variant="outline-secondary" :href="route('admin.calendar.index')">{{ __('calendar.back') }}</x-button>
            </div>
        </x-safe-form>
    </div>
@endsection
