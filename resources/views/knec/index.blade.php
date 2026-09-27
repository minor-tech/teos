{{-- resources/views/knec/index.blade.php --}}
{{-- The teacher's KNEC documents: those for the grades they teach, newest first, "New" since their last visit. --}}
@extends('layouts.app')

@section('title', __('knec.title'))

@section('content')
    <x-page-header :title="__('knec.title')" :description="__('knec.intro')" />

    <p class="small text-muted mb-3">
        {{ __('knec.for_grades', ['grades' => \App\Support\Knec\KnecLibrary::gradeText($myGrades)]) }}
        @if (Route::has('grades.edit') && auth()->user()->checkPermissionTo(\App\Enums\Permission::SchoolDayManage->value))
            <a href="{{ route('grades.edit') }}">{{ __('knec.change_grades') }}</a>
        @endif
    </p>

    @if ($documents->isEmpty())
        <x-empty-state icon="documents" :title="__('knec.empty')" :text="__('knec.empty_help')" />
    @else
        <ul class="teos-knec-list">
            @foreach ($documents as $document)
                @include('knec.partials.document-row', [
                    'document' => $document,
                    'url' => route('knec-documents.show', $document),
                    'isNew' => $document->created_at->gt($newSince),
                    'documentGrades' => $grades[$document->id] ?? [],
                ])
            @endforeach
        </ul>

        <div class="mt-3">{{ $documents->onEachSide(1)->links() }}</div>
    @endif
@endsection
