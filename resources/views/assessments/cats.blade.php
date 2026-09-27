{{-- resources/views/assessments/cats.blade.php --}}
{{-- CATs: a quick "New CAT" (class and learning area, out of, date; the name is worked out), then the marks grid or
     a scan of the mark sheet; and the teacher's CATs, newest first, with how many marks are in. --}}
@extends('layouts.app')

@section('title', __('assessments.cats.title'))

@section('content')
    <x-page-header :title="__('assessments.cats.title')" :description="__('assessments.cats.intro')" :back="route('assessments.index')" :back-label="__('assessments.back')" />

    @if ($subjects === [])
        <x-empty-state :title="__('timetable.no_assignments')" :text="__('assessments.no_subjects_help')">
            <div class="d-grid"><x-button :href="route('assignments.create')">{{ __('timetable.choose_teaching') }}</x-button></div>
        </x-empty-state>
    @else
        <div class="teos-columns">
            <section class="teos-card mb-3" aria-labelledby="new-cat-title">
                <h2 id="new-cat-title" class="teos-card-title mb-2">{{ __('assessments.cats.new') }}</h2>
                <x-safe-form :action="route('cats.store')">
                    <x-select name="subject" :label="__('assessments.subject')" :options="$subjects" :selected="$subject ?: null" :placeholder="__('learners.choose')" required />
                    <x-input name="name" :label="__('assessments.name')" maxlength="100" autocomplete="off" :help="__('assessments.cats.name_help')" />
                    <div class="row g-2">
                        <div class="col-6"><x-input name="out_of" type="number" inputmode="numeric" min="1" max="1000" :label="__('assessments.out_of')" :value="$outOf" required /></div>
                        <div class="col-6"><x-input name="assessed_on" type="date" :label="__('assessments.date')" :value="now()->toDateString()" required /></div>
                    </div>
                    <div class="d-grid"><x-button>{{ __('assessments.cats.create') }}</x-button></div>
                </x-safe-form>
                <p class="small text-muted mt-2 mb-0">{{ __('assessments.cats.scan_help') }}</p>
            </section>

            <section class="mb-3" aria-labelledby="cats-title">
                <h2 id="cats-title" class="visually-hidden">{{ __('assessments.cats.title') }}</h2>
                <form method="GET" action="{{ route('cats.index') }}" class="mb-3">
                    <x-select name="subject" :label="__('assessments.subject')" :placeholder="__('assessments.all_subjects')" :options="$subjects" :selected="$subject" data-teos-submit-on-change />
                </form>
                <ul class="teos-rows">
                    @forelse ($cats as $cat)
                        <li>
                            <a href="{{ route('assessments.show', $cat) }}" class="teos-rows-item">
                                <span class="teos-rows-main">
                                    <span class="teos-rows-title">{{ $cat->name }}</span>
                                    <span class="teos-rows-meta">{{ $cat->subject() }} · {{ $cat->assessed_on->translatedFormat('j M') }} · {{ __('assessments.out_of_short', ['out_of' => $cat->out_of]) }}</span>
                                </span>
                                <span class="small teos-num">{{ trans_choice('assessments.entered', $cat->entered_marks, ['count' => $cat->entered_marks]) }}</span>
                            </a>
                        </li>
                    @empty
                        <li><x-empty-state :title="__('assessments.cats.empty')" :text="__('assessments.cats.empty_help')" /></li>
                    @endforelse
                </ul>
                <div class="mt-3">{{ $cats->onEachSide(1)->links() }}</div>
            </section>
        </div>
    @endif
@endsection
