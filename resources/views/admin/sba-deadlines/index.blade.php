{{-- resources/views/admin/sba-deadlines/index.blade.php --}}
{{-- KNEC SBA deadlines published to every school's teachers. --}}
@extends('layouts.app')

@section('title', __('sba.admin.title'))

@section('content')
    <div class="teos-narrow">
        <p class="mb-1"><a href="{{ route('admin.home') }}">{{ __('admin.accuracy.back') }}</a></p>
        <h1 class="teos-page-title">{{ __('sba.admin.title') }}</h1>
        <p class="text-muted">{{ __('sba.admin.intro') }}</p>
        <div class="d-grid mb-3"><x-button :href="route('admin.sba-deadlines.create')">{{ __('sba.admin.add') }}</x-button></div>

        @forelse ($deadlines as $deadline)
            <a href="{{ route('admin.sba-deadlines.edit', $deadline) }}" class="teos-list-row">
                <span class="fw-semibold">{{ $deadline->title }}</span>
                <span class="small text-muted">
                    {{ $deadline->due_on->translatedFormat('j M Y') }}
                    · {{ $deadline->grade ? __('classes.grade', ['number' => $deadline->grade]) : __('sba.admin.all_grades') }}
                    · {{ $deadline->learning_area ?? __('sba.admin.all_areas') }}
                    · {{ trans_choice('sba.required', $deadline->required_assessments, ['count' => $deadline->required_assessments]) }}
                </span>
            </a>
        @empty
            <x-empty-state :title="__('sba.admin.none')" :text="__('sba.admin.none_help')" />
        @endforelse

        <div class="mt-3">{{ $deadlines->onEachSide(1)->links() }}</div>
    </div>
@endsection
