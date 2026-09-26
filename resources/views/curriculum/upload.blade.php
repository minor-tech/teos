{{-- resources/views/curriculum/upload.blade.php --}}
{{-- Step 1: download the template, fill it, upload. Step 2: preview (bad rows highlighted); saved only on confirm. --}}
@extends('layouts.app')

@section('title', __('curriculum.upload.title'))

@section('content')
    <div class="teos-narrow">
        <x-page-header :title="__('curriculum.upload.title')" :back="route('curriculum.index')" :back-label="__('curriculum.back')" />
        @if (! $pending)
            <ol class="ps-3">
                <li class="mb-2">
                    {{ __('curriculum.upload.step_template') }}
                    <div class="d-grid mt-2"><x-button variant="outline-primary" :href="route('curriculum.template')">{{ __('curriculum.upload.download') }}</x-button></div>
                </li>
                <li class="mb-2">{{ __('curriculum.upload.step_fill') }}</li>
                <li>{{ __('curriculum.upload.step_upload') }}</li>
            </ol>

            {{-- A plain form: a file can't be sent by the background save. --}}
            <form method="POST" action="{{ route('curriculum.upload.store') }}" enctype="multipart/form-data">
                @csrf
                <div class="mb-3">
                    <label for="field-file" class="form-label">{{ __('curriculum.upload.file') }}</label>
                    <input type="file" name="file" id="field-file" accept=".xlsx,.csv" required @class(['form-control', 'is-invalid' => $errors->has('file')])>
                    <x-field-error for="file" :message="$errors->first('file')" />
                    <div class="form-text">{{ __('curriculum.upload.file_help') }}</div>
                </div>
                <div class="d-grid"><x-button>{{ __('curriculum.upload.check') }}</x-button></div>
            </form>
        @else
            <p>{{ __('curriculum.upload.checked', ['file' => $pending['file']]) }}</p>

            @if ($pending['invalid_count'] > 0)
                <x-alert type="warning">{{ trans_choice('curriculum.upload.bad_rows', $pending['invalid_count'], ['count' => $pending['invalid_count']]) }}</x-alert>
                <div class="teos-grid-scroll mb-3" tabindex="0" role="region" aria-label="{{ __('ui.table') }}">
                    <table class="table table-sm small">
                        <thead>
                            <tr><th>{{ __('curriculum.upload.line') }}</th><th>{{ __('curriculum.upload.row') }}</th></tr>
                        </thead>
                        <tbody>
                            @foreach ($pending['invalid'] as $line => $bad)
                                <tr class="table-danger" data-teos-bad-row="{{ $line }}">
                                    <td>{{ $line }}</td>
                                    <td>
                                        {{ implode(' · ', array_filter($bad['cells'], fn ($cell) => $cell !== '')) }}
                                        <ul class="mb-0 ps-3">
                                            @foreach ($bad['problems'] as $problem)
                                                <li>{{ $problem }}</li>
                                            @endforeach
                                        </ul>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if ($pending['invalid_count'] > count($pending['invalid']))
                    <p class="small text-muted">{{ __('curriculum.upload.more_bad', ['count' => $pending['invalid_count'] - count($pending['invalid'])]) }}</p>
                @endif
            @endif

            @if ($pending['valid'] !== [])
                <h2 class="h6">{{ __('curriculum.upload.will_add') }}</h2>
                @foreach ($plan['areas'] as $area)
                    <div class="teos-list-row">
                        <span class="fw-semibold">
                            {{ \App\Enums\Grade::from($area['grade'])->label() }} · {{ $area['name'] }}
                            @if ($area['new'])
                                <span class="badge text-bg-success">{{ __('curriculum.upload.new') }}</span>
                            @endif
                        </span>
                        <span class="text-muted small">
                            {{ $area['strands'] + $area['sub_strands'] === 0
                                ? __('curriculum.upload.nothing_new')
                                : __('curriculum.upload.adds', ['strands' => $area['strands'], 'sub_strands' => $area['sub_strands']]) }}
                        </span>
                    </div>
                @endforeach

                <x-safe-form :action="route('curriculum.upload.confirm')" class="mt-3">
                    <x-field-error for="file" class="d-block mb-2" />
                    <div class="d-grid">
                        <x-button>{{ trans_choice('curriculum.upload.confirm', count($pending['valid']), ['count' => count($pending['valid'])]) }}</x-button>
                    </div>
                    @if ($pending['invalid_count'] > 0)
                        <p class="small text-muted mt-2">{{ __('curriculum.upload.skipped_note') }}</p>
                    @endif
                </x-safe-form>
            @else
                <p>{{ __('curriculum.upload.nothing_to_save') }}</p>
            @endif

            <x-safe-form :action="route('curriculum.upload.cancel')" method="DELETE" class="mt-2">
                <div class="d-grid"><x-button variant="outline-secondary">{{ __('curriculum.upload.start_again') }}</x-button></div>
            </x-safe-form>
        @endif
    </div>
@endsection
