{{-- resources/views/curriculum/index.blade.php --}}
@extends('layouts.app')

@section('title', __('curriculum.school_title'))

@section('content')
    <h1 class="teos-page-title">{{ __('curriculum.school_title') }}</h1>
    <p class="text-muted">{{ __('curriculum.school_intro') }}</p>

    <nav class="btn-group w-100 mb-3" aria-label="{{ __('curriculum.school_title') }}">
        @foreach ($grades as $option)
            <a
                href="{{ route('curriculum.index', ['grade' => $option->value]) }}"
                @class(['btn', 'btn-primary' => $option === $grade, 'btn-outline-primary' => $option !== $grade])
                @if ($option === $grade) aria-current="page" @endif
            >{{ $option->label() }}</a>
        @endforeach
    </nav>

    @can('create', \App\Models\LearningArea::class)
        <x-safe-form :action="route('curriculum.store')" class="mb-3">
            <input type="hidden" name="grade" value="{{ $grade->value }}">
            <x-input name="name" :label="__('curriculum.quick_add', ['grade' => $grade->label()])" :help="__('curriculum.quick_add_help')" maxlength="100" autocomplete="off" required />
            <div class="d-grid gap-2">
                <x-button>{{ __('curriculum.add') }}</x-button>
                <x-button variant="outline-secondary" :href="route('curriculum.upload')">{{ __('curriculum.upload.link') }}</x-button>
            </div>
        </x-safe-form>
    @endcan

    @forelse ($areas as $area)
        <a href="{{ route('curriculum.show', $area) }}" class="teos-list-row">
            <span class="fw-semibold">{{ $area->name }}</span>
            <span class="text-muted small">
                {{ trans_choice('curriculum.strands', $area->strands_count, ['count' => $area->strands_count]) }}
                @if ($area->creator)
                    · {{ __('curriculum.added_by', ['name' => $area->creator->name]) }}
                @endif
            </span>
        </a>
    @empty
        <x-empty-state :title="__('curriculum.school_empty', ['grade' => $grade->label()])" :text="__('curriculum.school_empty_help')" />
    @endforelse

    <div class="mt-3">{{ $areas->onEachSide(1)->links() }}</div>
@endsection
