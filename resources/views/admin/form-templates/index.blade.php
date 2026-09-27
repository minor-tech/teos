{{-- resources/views/admin/form-templates/index.blade.php --}}
{{-- Official form templates: each form, whether its official file is in docs/templates, the templates uploaded for it
     (in use or not), and the upload form. --}}
@extends('layouts.app')

@section('title', __('forms.templates.title'))

@section('content')
    <x-page-header :title="__('forms.templates.title')" :description="__('forms.templates.intro')" />

    <div class="teos-forms-grid mb-4">
        @foreach ($forms as $definition)
            <section class="teos-card">
                <h2 class="teos-card-title mb-1">{{ $definition->name() }}</h2>
                <p class="small mb-2"><span @class(['teos-template-badge', 'is-official' => \App\Models\FormTemplate::activeFor($definition->key) !== null])>{{ \App\Support\Forms\FormRender::templateLabel($definition->key) }}</span></p>
                @if ($definition->officialFile)
                    <p class="small text-muted">{{ is_file(base_path($definition->officialFile)) ? __('forms.templates.file_found', ['file' => $definition->officialFile]) : __('forms.templates.file_missing', ['file' => $definition->officialFile]) }}</p>
                @endif
                <ul class="list-unstyled small mb-0">
                    @foreach ($templates->get($definition->key, collect()) as $template)
                        <li><a href="{{ route('admin.form-templates.show', $template) }}">{{ $template->source }}</a> · {{ $template->status === 'active' ? __('forms.templates.active') : __('forms.templates.draft') }}</li>
                    @endforeach
                </ul>
            </section>
        @endforeach
    </div>

    <section class="teos-card teos-narrow" aria-labelledby="upload-title">
        <h2 id="upload-title" class="teos-card-title mb-2">{{ __('forms.templates.upload') }}</h2>
        <x-safe-form :action="route('admin.form-templates.store')" enctype="multipart/form-data">
            <x-select name="form_key" :label="__('forms.templates.form')" :options="collect($forms)->mapWithKeys(fn ($definition) => [$definition->key => $definition->name()])->all()" required />
            <x-input name="source" :label="__('forms.templates.source')" :help="__('forms.templates.source_help')" maxlength="200" required />
            <x-input name="source_date" type="date" :label="__('forms.templates.source_date')" :max="now()->toDateString()" />
            <x-input name="file" type="file" accept="application/pdf,.pdf" :label="__('forms.templates.file')" />
            <x-input name="pages[]" id="field-pages" type="file" accept="image/png,image/jpeg,image/webp" multiple :label="__('forms.templates.pages')" :help="__('forms.templates.pages_help')" required />
            <x-field-error for="pages" class="d-block mb-2" />
            <div class="d-grid"><x-button>{{ __('forms.templates.save') }}</x-button></div>
        </x-safe-form>
    </section>
@endsection
