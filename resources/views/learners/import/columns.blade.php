{{-- resources/views/learners/import/columns.blade.php --}}
{{-- Shown only when TEOS isn't sure which spreadsheet column holds what. --}}
@extends('layouts.app')

@section('title', __('learners.import.columns_title'))

@section('content')
    <div class="teos-narrow">
        <h1 class="teos-page-title">{{ __('learners.import.columns_title') }}</h1>
        <p>{{ __('learners.import.columns_intro', ['file' => $file]) }}</p>

        <x-safe-form :action="route('learners.import.columns.store')">
            @foreach (\App\Support\Learners\LearnerSheet::FIELDS as $field)
                <x-select
                    :name="$field"
                    :label="__('learners.import.field.'.$field)"
                    :placeholder="__('learners.import.not_in_file')"
                    :options="$options"
                    :selected="$mapping[$field]"
                />
            @endforeach

            <x-checkbox name="header" :label="__('learners.import.has_header')" :checked="$hasHeader" />
            <x-checkbox name="surname_first" :label="__('learners.import.surname_first')" />

            @if ($sample !== [])
                <h2 class="h6">{{ __('learners.import.sample_title') }}</h2>
                <ul class="list-unstyled small text-muted">
                    @foreach ($sample as $row)
                        <li>{{ implode(' · ', array_filter([$row['admission_number'], $row['full_name'] ?: trim($row['first_name'].' '.$row['middle_name'].' '.$row['last_name']), $row['gender']])) }}</li>
                    @endforeach
                </ul>
            @endif

            <div class="d-grid"><x-button>{{ __('learners.import.continue') }}</x-button></div>
        </x-safe-form>

        <x-safe-form :action="route('learners.import.cancel')" method="DELETE" class="mt-2">
            <div class="d-grid"><x-button variant="outline-secondary">{{ __('learners.import.start_again') }}</x-button></div>
        </x-safe-form>
    </div>
@endsection
