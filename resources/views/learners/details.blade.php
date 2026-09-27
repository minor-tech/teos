{{-- resources/views/learners/details.blade.php --}}
{{-- Learner record fields from Excel or CSV: download the template, upload, check the preview, save. --}}
@extends('layouts.app')

@section('title', __('learners.details.title'))

@section('content')
    <div class="teos-narrow">
        <x-page-header :title="__('learners.details.title')" :back="route('learners.index')" :back-label="__('learners.back')" :description="__('learners.details.intro')" />
        <p class="small text-muted">{{ __('learners.record.help') }}</p>

        @if ($preview === null)
            <div class="d-grid mb-3"><x-button variant="outline-secondary" :href="route('learners.details.template')"><x-icon name="download" :size="18" />{{ __('learners.details.template') }}</x-button></div>
            <x-safe-form :action="route('learners.details.upload')" enctype="multipart/form-data">
                <x-input name="file" type="file" accept=".xlsx,.csv" :label="__('learners.details.file')" :help="__('learners.details.file_help')" required />
                <div class="d-grid"><x-button>{{ __('learners.details.read') }}</x-button></div>
            </x-safe-form>
        @else
            @php
                $good = collect($preview)->filter(fn ($row) => $row['problems'] === [] && $row['values'] !== [])->count();
            @endphp
            <p class="fw-semibold">{{ trans_choice('learners.details.will_update', $good, ['count' => $good]) }}</p>
            <ul class="teos-rows mb-3">
                @foreach ($preview as $row)
                    <li>
                        <div class="teos-rows-item">
                            <span class="teos-rows-main">
                                <span class="teos-rows-title">{{ $row['name'] ?? $row['admission_number'] }} <span class="text-muted small">{{ $row['admission_number'] }}</span></span>
                                @if ($row['problems'] !== [])
                                    <span class="small text-danger">{{ implode(' ', $row['problems']) }}</span>
                                @else
                                    <span class="teos-rows-meta">{{ implode(', ', array_map(fn ($field) => __('learners.record.'.$field), array_keys($row['values']))) ?: __('learners.details.nothing') }}</span>
                                @endif
                            </span>
                        </div>
                    </li>
                @endforeach
            </ul>
            <x-safe-form :action="route('learners.details.confirm')">
                <div class="d-grid"><x-button>{{ __('learners.details.save') }}</x-button></div>
            </x-safe-form>
            <form method="POST" action="{{ route('learners.details.cancel') }}" class="mt-2">
                @csrf
                @method('DELETE')
                <div class="d-grid"><x-button variant="outline-secondary">{{ __('learners.details.start_again') }}</x-button></div>
            </form>
        @endif
    </div>
@endsection
