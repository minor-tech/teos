{{-- resources/views/admin/curriculum/index.blade.php --}}
@extends('layouts.app')

@section('title', __('curriculum.title'))

@section('content')
    <h1 class="teos-page-title">{{ __('curriculum.title') }}</h1>
    <p class="text-muted">{{ __('curriculum.intro') }}</p>

    <nav class="btn-group w-100 mb-3" aria-label="{{ __('curriculum.title') }}">
        @foreach ($grades as $option)
            <a
                href="{{ route('admin.curriculum.index', ['grade' => $option->value]) }}"
                @class(['btn', 'btn-primary' => $option === $grade, 'btn-outline-primary' => $option !== $grade])
                @if ($option === $grade) aria-current="page" @endif
            >{{ $option->label() }}</a>
        @endforeach
    </nav>

    @forelse ($areas as $area)
        <a href="{{ route('admin.curriculum.show', $area) }}" class="teos-list-row">
            <span class="fw-semibold">{{ $area->name }}</span>
            <span class="text-muted small">{{ trans_choice('curriculum.strands', $area->strands_count, ['count' => $area->strands_count]) }}</span>
        </a>
    @empty
        <x-empty-state :title="__('curriculum.empty')" :text="__('curriculum.empty_help')" />
    @endforelse

    <h2 class="h6 mt-4">{{ __('curriculum.add_area') }}</h2>
    <x-safe-form :action="route('admin.curriculum.store')">
        <input type="hidden" name="grade" value="{{ $grade->value }}">
        <x-input name="name" :label="__('curriculum.area_name')" maxlength="100" required />
        <div class="d-grid"><x-button variant="outline-primary">{{ __('curriculum.add') }}</x-button></div>
    </x-safe-form>
@endsection
