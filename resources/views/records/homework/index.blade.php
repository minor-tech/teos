{{-- resources/views/records/homework/index.blade.php --}}
{{-- Homework for a class: set it (class and learning area you teach), the list with who didn't submit, and each
     learner's completion this year. --}}
@extends('layouts.app')

@section('title', __('records.homework.title'))

@section('content')
    <x-page-header :title="__('records.homework.title')" :description="__('records.homework.intro')" />

    @if ($classes->isEmpty())
        <x-empty-state icon="classes" :title="__('records.no_classes')" :text="__('records.no_classes_help')" />
    @else
        <div class="teos-columns">
            <section class="teos-card mb-3" aria-labelledby="set-title">
                <h2 id="set-title" class="teos-card-title mb-2">{{ __('records.homework.add') }}</h2>
                <x-safe-form :action="route('homework.store')" :reset-on-success="true">
                    <x-select name="subject" :label="__('records.homework.subject')" :options="$subjects" :placeholder="__('learners.choose')" :selected="$class ? collect(array_keys($subjects))->first(fn ($key) => str_starts_with($key, $class->id.'-')) : null" required />
                    <x-input name="title" :label="__('records.homework.what')" maxlength="150" autocomplete="off" required />
                    <div class="row g-2">
                        <div class="col-6"><x-input name="set_on" type="date" :label="__('records.homework.set_on')" :value="now()->toDateString()" :max="now()->toDateString()" required /></div>
                        <div class="col-6"><x-input name="due_on" type="date" :label="__('records.homework.due_on')" :value="now()->addDays(2)->toDateString()" required /></div>
                    </div>
                    <div class="d-grid"><x-button>{{ __('records.homework.save') }}</x-button></div>
                </x-safe-form>
            </section>

            <section class="mb-3">
                @include('records.partials.class-picker', ['action' => route('homework.index')])

                @if ($homework === null || $homework->isEmpty())
                    <x-empty-state icon="planner" :title="__('records.homework.none')" :text="__('records.homework.none_help')" />
                @else
                    <ul class="teos-rows">
                        @foreach ($homework as $item)
                            <li>
                                <a href="{{ route('homework.show', $item) }}" class="teos-rows-item">
                                    <span class="teos-rows-main">
                                        <span class="teos-rows-title">{{ $item->title }}</span>
                                        <span class="teos-rows-meta">{{ $item->learningArea?->name }} · {{ __('records.homework.due', ['date' => $item->due_on->translatedFormat('D j M')]) }}</span>
                                    </span>
                                    @if ($item->checked)
                                        <span @class(['teos-status', 'teos-status-uploaded' => $item->misses_count === 0, 'teos-status-scoring' => $item->misses_count > 0])>{{ trans_choice('records.homework.missing', $item->misses_count, ['count' => $item->misses_count]) }}</span>
                                    @else
                                        <span class="teos-status teos-status-not_open">{{ __('records.homework.unchecked') }}</span>
                                    @endif
                                </a>
                            </li>
                        @endforeach
                    </ul>
                    <div class="mt-3">{{ $homework->onEachSide(1)->links() }}</div>
                @endif
            </section>
        </div>

        @if ($stats)
            <section class="teos-card" aria-labelledby="completion-title">
                <h2 id="completion-title" class="teos-card-title mb-1">{{ __('records.homework.completion') }}</h2>
                <p class="small">{{ $stats['class_rate'] !== null ? __('records.homework.class_rate', ['rate' => $stats['class_rate']]) : __('records.homework.class_rate_none') }}</p>
                @if ($stats['checked'] > 0)
                    <ul class="teos-rows">
                        @foreach ($learners->sortBy(fn ($learner) => $stats['learners'][$learner->id]['rate'] ?? 100) as $learner)
                            <li><div class="teos-rows-item"><span class="teos-rows-main"><span class="teos-rows-title">{{ $learner->full_name }}</span></span><span class="teos-num fw-semibold">{{ __('records.homework.learner_rate', ['rate' => $stats['learners'][$learner->id]['rate']]) }}</span></div></li>
                        @endforeach
                    </ul>
                @endif
            </section>
        @endif
    @endif
@endsection
