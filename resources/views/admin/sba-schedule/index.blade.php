{{-- resources/views/admin/sba-schedule/index.blade.php --}}
{{-- KNEC's SBA schedule as teachers get it: each entry with its grades, tool, learning areas, dates and source. --}}
@extends('layouts.app')

@section('title', __('knec.schedule.title'))

@section('content')
    <x-page-header :title="__('knec.schedule.title')" :description="__('knec.schedule.intro')">
        <x-slot:actions>
            <x-button :href="route('admin.sba-schedule.create')"><x-icon name="plus" :size="18" />{{ __('knec.schedule.add') }}</x-button>
        </x-slot:actions>
    </x-page-header>
    <p class="small text-muted">{{ __('knec.schedule.source_note') }}</p>

    @if ($entries->isEmpty())
        <x-empty-state icon="sba" :title="__('knec.schedule.none')" :text="__('knec.schedule.none_help')">
            <div class="d-grid"><x-button variant="outline-primary" :href="route('admin.knec-documents.index')">{{ __('knec.admin.title') }}</x-button></div>
        </x-empty-state>
    @else
        <ul class="teos-schedule-list">
            @foreach ($entries as $entry)
                <li class="teos-schedule-item">
                    <div class="teos-schedule-head">
                        <a href="{{ route('admin.sba-schedule.edit', $entry) }}" class="fw-semibold">
                            @if ($entry->section)<span class="teos-num text-muted">{{ $entry->section }}</span>@endif
                            {{ $entry->level_label }}
                        </a>
                        @if ($entry->isPast())
                            <span class="teos-chip">{{ __('knec.closed') }}</span>
                        @endif
                    </div>
                    <p class="mb-1 small"><strong>{{ $entry->tool_type->label() }}</strong> · {{ $entry->areasText() }}</p>
                    <p class="mb-0 small teos-num">
                        {{ __('knec.schedule.dates', ['opens' => $entry->opens_on->translatedFormat('j M Y'), 'upload' => $entry->upload_by->translatedFormat('j M Y')]) }}
                        · {{ $entry->document ? ($entry->document->reference ?? $entry->document->title).($entry->page ? ', '.__('knec.from_page', ['page' => $entry->page]) : '') : __('knec.schedule.no_document') }}
                    </p>
                </li>
            @endforeach
        </ul>
        <div class="mt-3">{{ $entries->onEachSide(1)->links() }}</div>
    @endif
@endsection
