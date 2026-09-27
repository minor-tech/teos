{{-- resources/views/admin/form-templates/show.blade.php --}}
{{-- One official template: its pages, "Detect fields", and the mapping review (each field: label, where it is, what
     TEOS data fills it), saved or saved and switched on. --}}
@extends('layouts.app')

@section('title', __('forms.templates.map_title'))

@section('content')
    <x-page-header :title="$definition?->name() ?? $template->form_key" :back="route('admin.form-templates.index')" :back-label="__('forms.templates.title')" :description="$template->source.($template->source_date ? ', '.$template->source_date->translatedFormat('j M Y') : '')" />

    <p class="small"><span @class(['teos-template-badge', 'is-official' => $template->status === 'active'])>{{ $template->status === 'active' ? __('forms.templates.active') : __('forms.templates.draft') }}</span></p>

    @if ($template->status === 'detecting')
        <div data-teos-scan-poll="{{ route('admin.form-templates.status', $template) }}">
            <x-loading :label="__('forms.templates.detecting')" />
        </div>
    @else
        @if ($template->error)
            <x-alert type="warning">{{ $template->error }}</x-alert>
        @endif
        <x-safe-form :action="route('admin.form-templates.detect', $template)" class="mb-3">
            <p class="small text-muted mb-2">{{ __('forms.templates.no_learner_data') }}</p>
            <div class="d-grid d-sm-block"><x-button variant="outline-primary"><x-icon name="extract" :size="18" />{{ __('forms.templates.detect') }}</x-button></div>
        </x-safe-form>
    @endif

    <div class="teos-template-pages mb-3">
        @foreach ($template->page_images ?? [] as $index => $path)
            <img src="{{ route('forms.template-page', [$template, $index + 1]) }}" alt="{{ __('forms.templates.page') }} {{ $index + 1 }}" loading="lazy">
        @endforeach
    </div>

    <h2 class="h6">{{ __('forms.templates.map_title') }}</h2>
    <p class="small text-muted">{{ __('forms.templates.map_help') }}</p>
    <x-safe-form :action="route('admin.form-templates.map', $template)" method="PUT">
        <x-field-error for="fields" class="d-block mb-2" />
        @php $fields = $template->fields ?? []; @endphp
        @foreach ([...$fields, ['label' => '', 'page' => 1, 'x' => 10, 'y' => 10, 'width' => 30, 'height' => 3, 'kind' => 'text', 'source' => null, 'new' => true]] as $index => $field)
            <fieldset @class(['teos-card mb-2 teos-template-field', 'is-new' => $field['new'] ?? false])>
                <legend class="visually-hidden">{{ $field['label'] ?: __('forms.templates.add_field') }}</legend>
                @if ($field['new'] ?? false)
                    <p class="small fw-semibold mb-1">{{ __('forms.templates.add_field') }}</p>
                @endif
                <div class="row g-2">
                    <div class="col-md-4"><x-input :name="'fields['.$index.'][label]'" :id="'f'.$index.'-label'" :label="__('forms.templates.label')" :value="$field['label']" maxlength="120" /></div>
                    <div class="col-md-4"><x-select :name="'fields['.$index.'][source]'" :id="'f'.$index.'-source'" :label="__('forms.templates.map_to')" :options="$sources" :placeholder="__('forms.templates.leave_blank')" :selected="$field['source']" /></div>
                    <div class="col-6 col-md-2"><x-select :name="'fields['.$index.'][kind]'" :id="'f'.$index.'-kind'" :label="__('forms.templates.kind')" :options="__('forms.templates.kinds')" :selected="$field['kind']" /></div>
                    <div class="col-6 col-md-2"><x-input :name="'fields['.$index.'][page]'" :id="'f'.$index.'-page'" type="number" :label="__('forms.templates.page')" :value="$field['page']" min="1" /></div>
                    @foreach (['x', 'y', 'width', 'height'] as $coordinate)
                        <div class="col-3"><x-input :name="'fields['.$index.']['.$coordinate.']'" :id="'f'.$index.'-'.$coordinate" type="number" step="0.1" :label="__('forms.templates.'.$coordinate)" :value="$field[$coordinate]" /></div>
                    @endforeach
                </div>
            </fieldset>
        @endforeach
        <x-checkbox name="activate" :label="__('forms.templates.activate')" :checked="$template->status === 'active'" />
        <div class="d-grid d-sm-block"><x-button>{{ __('forms.templates.save_mapping') }}</x-button></div>
    </x-safe-form>

    <x-safe-form :action="route('admin.form-templates.destroy', $template)" method="DELETE" class="mt-4">
        <div class="d-grid d-sm-block"><x-button variant="outline-danger">{{ __('forms.templates.delete') }}</x-button></div>
    </x-safe-form>
@endsection
