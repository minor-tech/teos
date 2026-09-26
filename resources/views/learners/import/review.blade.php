{{-- resources/views/learners/import/review.blade.php --}}
{{-- Check what was read before saving: fix, untick, save. Learners already on the list are skipped. --}}
@extends('layouts.app')

@section('title', __('learners.import.review_title'))

@section('content')
    <x-page-header :title="__('learners.import.review_title')" />
    <p class="mb-1">{{ __('learners.import.review_intro', ['class' => \App\Support\Learners\ManagedClasses::label($class)]) }}</p>
    <p class="small text-muted">
        {{ $draft['file'] ? __('learners.import.from_file', ['file' => $draft['file']]) : __('learners.import.from_paste') }}
        · {{ trans_choice('learners.import.summary_new', $toSave, ['count' => $toSave]) }}
        @if ($skipped > 0)
            · {{ trans_choice('learners.import.summary_skipped', $skipped, ['count' => $skipped]) }}
        @endif
        @if ($withProblems > 0)
            · <span class="text-danger">{{ trans_choice('learners.import.summary_problems', $withProblems, ['count' => $withProblems]) }}</span>
        @endif
    </p>

    @if ($draft['full_names'] ?? false)
        <form method="POST" action="{{ route('learners.import.swap-names') }}" class="mb-3">
            @csrf
            <button type="submit" class="btn btn-link btn-sm p-0">{{ __('learners.import.swap_names') }}</button>
        </form>
    @endif

    @if ($rows === [])
        <x-empty-state :title="__('learners.import.nothing_read')" />
    @else
        <x-safe-form :action="route('learners.import.confirm')">
            <x-field-error for="rows" class="d-block mb-2" />

            <x-review-summary :rows="$rows" />
            <x-review-grid :columns="$columns" :rows="$rows" />

            <div class="teos-sticky-actions d-grid">
                <x-button data-teos-review-submit>
                    <span
                        data-teos-review-count
                        data-one="{{ trans_choice('learners.import.save', 1, ['count' => ':count']) }}"
                        data-many="{{ trans_choice('learners.import.save', 2, ['count' => ':count']) }}"
                    >{{ trans_choice('learners.import.save', $toSave, ['count' => $toSave]) }}</span>
                </x-button>
            </div>
        </x-safe-form>
    @endif

    <x-safe-form :action="route('learners.import.cancel')" method="DELETE" class="mt-2">
        <div class="d-grid"><x-button variant="outline-secondary">{{ __('learners.import.start_again') }}</x-button></div>
    </x-safe-form>
@endsection
