{{-- resources/views/classes/index.blade.php --}}
@extends('layouts.app')

@section('title', __('classes.title'))

@section('content')
    <h1 class="teos-page-title">{{ __('classes.title') }}</h1>

    @if ($canCreate)
        <div class="d-grid mb-3">
            <x-button :href="route('classes.create')">{{ __('classes.add') }}</x-button>
        </div>
    @endif

    @forelse ($classes as $class)
        <div class="teos-list-row">
            <span class="d-flex justify-content-between align-items-center gap-2">
                <span class="fw-semibold">{{ $class->name }}</span>
                @can('update', $class)
                    <x-button variant="link" size="sm" :href="route('classes.edit', $class)">{{ __('classes.edit') }}</x-button>
                @endcan
            </span>
            <span class="text-muted small">{{ __('classes.line', [
                'year' => $class->year,
                'teacher' => $class->classTeacher?->name ?? __('classes.no_class_teacher'),
            ]) }}</span>
            <a class="small" href="{{ route('learners.index', ['class' => $class->id]) }}">{{ trans_choice('classes.learners', $class->learner_classes_count, ['count' => $class->learner_classes_count]) }}</a>
        </div>
    @empty
        <x-empty-state :title="__('classes.empty')" :text="$canCreate ? __('classes.empty_help') : null" />
    @endforelse

    <div class="mt-3">{{ $classes->onEachSide(1)->links() }}</div>
@endsection
