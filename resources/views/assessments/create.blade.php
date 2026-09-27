{{-- resources/views/assessments/create.blade.php --}}
{{-- Pick the class and learning area, then name, type, date and how it's scored. --}}
@extends('layouts.app')

@section('title', __('assessments.new'))

@section('content')
    <div class="teos-narrow">
        <x-page-header :title="__('assessments.new')" :back="route('assessments.index')" :back-label="__('assessments.back')" />
        @if ($entry)
            <x-alert type="info">{{ __('sba.linking.creating_for', ['tool' => $entry->tool_type->label(), 'level' => $entry->level_label, 'date' => $entry->upload_by->translatedFormat('j M Y')]) }}</x-alert>
        @endif
        <form method="GET" action="{{ route('assessments.create') }}" class="mb-3">
            @if ($entry)
                <input type="hidden" name="entry" value="{{ $entry->id }}">
                @if (request()->filled('class'))<input type="hidden" name="class" value="{{ request()->integer('class') }}">@endif
            @endif
            <x-select name="subject" :label="__('assessments.subject')" :placeholder="__('learners.choose')" :options="$subjects" :selected="$subject" data-teos-submit-on-change />
            <noscript><div class="d-grid"><x-button variant="outline-primary">{{ __('learners.move.load') }}</x-button></div></noscript>
        </form>

        @if ($subject)
            <x-safe-form :action="route('assessments.store')">
                <input type="hidden" name="subject" value="{{ $subject }}">
                @if ($entry)
                    <input type="hidden" name="sba_schedule_entry_id" value="{{ $entry->id }}">
                    <x-field-error for="sba_schedule_entry_id" class="d-block mb-2" />
                @endif
                <x-field-error for="subject" class="d-block mb-2" />
                <x-input name="name" :label="__('assessments.name')" :placeholder="__('assessments.name_example')" :value="$entry ? 'KNEC SBA · '.$entry->tool_type->label() : null" maxlength="100" autocomplete="off" required />
                <div class="row g-2">
                    <div class="col-6"><x-select name="type" :label="__('assessments.type')" :options="$types" :selected="$entry ? 'sba' : 'cat'" /></div>
                    <div class="col-6"><x-input name="assessed_on" type="date" :label="__('assessments.date')" :value="now()->toDateString()" required /></div>
                </div>
                @include('assessments.partials.scoring', ['strands' => $strands, 'selected' => [], 'outOf' => 100, 'locked' => false, 'scoring' => 'marks', 'rubrics' => $rubrics, 'rubricId' => null])
                <div class="d-grid"><x-button>{{ __('assessments.create') }}</x-button></div>
            </x-safe-form>
        @endif
    </div>
@endsection
