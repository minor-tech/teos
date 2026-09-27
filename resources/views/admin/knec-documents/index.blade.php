{{-- resources/views/admin/knec-documents/index.blade.php --}}
{{-- The super admin's KNEC documents, newest first, with how many schedule entries each circular gave. --}}
@extends('layouts.app')

@section('title', __('knec.admin.title'))

@section('content')
    <x-page-header :title="__('knec.admin.title')" :description="__('knec.admin.intro')">
        <x-slot:actions>
            <x-button :href="route('admin.knec-documents.create')"><x-icon name="plus" :size="18" />{{ __('knec.admin.add') }}</x-button>
        </x-slot:actions>
    </x-page-header>

    @if ($documents->isEmpty())
        <x-empty-state icon="documents" :title="__('knec.admin.none')" :text="__('knec.admin.none_help')" />
    @else
        <ul class="teos-knec-list">
            @foreach ($documents as $document)
                @include('knec.partials.document-row', [
                    'document' => $document,
                    'url' => route('admin.knec-documents.show', $document),
                    'documentGrades' => $grades[$document->id] ?? [],
                    'extra' => $document->isCircular() ? trans_choice('knec.admin.entries', $document->schedule_entries_count, ['count' => $document->schedule_entries_count]) : null,
                ])
            @endforeach
        </ul>

        <div class="mt-3">{{ $documents->onEachSide(1)->links() }}</div>
    @endif
@endsection
