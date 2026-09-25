{{-- resources/views/assessments/create.blade.php --}}
{{-- Pick the class and learning area, then name, type, date and how it's scored. --}}
@extends('layouts.app')

@section('title', __('assessments.new'))

@section('content')
    <div class="teos-narrow">
        <p class="mb-1"><a href="{{ route('assessments.index') }}">{{ __('assessments.back') }}</a></p>
        <h1 class="teos-page-title">{{ __('assessments.new') }}</h1>

        <form method="GET" action="{{ route('assessments.create') }}" class="mb-3">
            <x-select name="subject" :label="__('assessments.subject')" :placeholder="__('learners.choose')" :options="$subjects" :selected="$subject" data-teos-submit-on-change />
            <noscript><div class="d-grid"><x-button variant="outline-primary">{{ __('learners.move.load') }}</x-button></div></noscript>
        </form>

        @if ($subject)
            <x-safe-form :action="route('assessments.store')">
                <input type="hidden" name="subject" value="{{ $subject }}">
                <x-field-error for="subject" class="d-block mb-2" />
                <x-input name="name" :label="__('assessments.name')" :placeholder="__('assessments.name_example')" maxlength="100" autocomplete="off" required />
                <div class="row g-2">
                    <div class="col-6"><x-select name="type" :label="__('assessments.type')" :options="$types" selected="cat" /></div>
                    <div class="col-6"><x-input name="assessed_on" type="date" :label="__('assessments.date')" :value="now()->toDateString()" required /></div>
                </div>
                @include('assessments.partials.scoring', ['strands' => $strands, 'selected' => [], 'outOf' => 100, 'locked' => false, 'scoring' => 'marks'])
                <div class="d-grid"><x-button>{{ __('assessments.create') }}</x-button></div>
            </x-safe-form>
        @endif
    </div>
@endsection
