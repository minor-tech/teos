{{-- resources/views/learners/import/start.blade.php --}}
{{-- Add many learners: type/paste a list or upload the school's Excel list. Nothing is saved before the review. --}}
@extends('layouts.app')

@section('title', __('learners.import.title'))

@section('content')
    <div class="teos-narrow">
        <p class="mb-1"><a href="{{ route('learners.index') }}">{{ __('learners.back_to_list') }}</a></p>
        <h1 class="teos-page-title">{{ __('learners.import.title') }}</h1>

        @if ($classes === [])
            <x-empty-state :title="__('learners.empty')" :text="__('learners.needs_class')">
                <div class="d-grid"><x-button :href="route('classes.create')">{{ __('learners.add_class') }}</x-button></div>
            </x-empty-state>
        @else
            <p class="text-muted">{{ __('learners.import.intro') }}</p>

            <nav class="btn-group w-100 mb-3" aria-label="{{ __('learners.import.title') }}">
                @foreach (['paste' => __('learners.import.tab_paste'), 'excel' => __('learners.import.tab_excel')] as $key => $label)
                    <a
                        href="{{ route('learners.import', array_filter(['via' => $key, 'class' => $classId, 'new' => 1])) }}"
                        @class(['btn', 'btn-primary' => $tab === $key, 'btn-outline-primary' => $tab !== $key])
                        @if ($tab === $key) aria-current="page" @endif
                    >{{ $label }}</a>
                @endforeach
                @if (Route::has('scans.create'))
                    <a href="{{ route('scans.create', ['kind' => 'class_list', 'class' => $classId]) }}" class="btn btn-outline-primary">{{ __('learners.import.tab_scan') }}</a>
                @endif
            </nav>

            @if ($tab === 'paste')
                <x-safe-form :action="route('learners.import.paste')">
                    <x-select name="class_id" :label="__('learners.class')" :placeholder="__('learners.choose')" :options="$classes" :selected="$classId" required />
                    <x-textarea
                        name="list"
                        :label="__('learners.import.paste_label')"
                        :help="__('learners.import.paste_help')"
                        rows="10"
                        autocomplete="off"
                        spellcheck="false"
                        required
                    />
                    <x-checkbox name="surname_first" :label="__('learners.import.surname_first')" />
                    <div class="d-grid"><x-button>{{ __('learners.import.read_list') }}</x-button></div>
                </x-safe-form>
            @else
                <p class="small">{{ __('learners.import.template_step') }}</p>
                <div class="d-grid mb-3">
                    <x-button variant="outline-primary" :href="route('learners.import.template')">{{ __('learners.import.download_template') }}</x-button>
                </div>

                <x-safe-form :action="route('learners.import.upload')" enctype="multipart/form-data">
                    <x-select name="class_id" :label="__('learners.class')" :placeholder="__('learners.choose')" :options="$classes" :selected="$classId" required />
                    <div class="mb-3">
                        <label for="field-file" class="form-label">{{ __('learners.import.file') }}</label>
                        <input type="file" name="file" id="field-file" accept=".xlsx,.csv" required class="form-control">
                        <x-field-error for="file" />
                        <div class="form-text">{{ __('learners.import.file_help') }}</div>
                    </div>
                    <div class="d-grid"><x-button>{{ __('learners.import.read_file') }}</x-button></div>
                </x-safe-form>
            @endif
        @endif
    </div>
@endsection
