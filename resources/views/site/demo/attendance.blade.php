{{-- resources/views/site/demo/attendance.blade.php --}}
{{-- Demo register, like the real one (App\Support\Site\GuestDemo::register): search a learner and tap to mark them
     absent, tap a chip for late or excused, the live summary; Save opens the sign-up sheet. Below, the register
     grid with sample weeks. Nothing is sent anywhere. --}}
@extends('layouts.demo')

@section('title', __('site.demo.attendance'))

@section('content')
    @php
        $register = $demo['register'];
        $grid = $demo['grid'];
        $learners = $demo['learners'];
    @endphp

    <x-page-header :title="$register->class->name" :subtitle="$register->areaName()" />

    <div class="teos-book-page">
        <section class="teos-card teos-marking" aria-labelledby="mark-title">
            <div class="teos-card-head">
                <h2 id="mark-title" class="teos-card-title">{{ __('attendance.today.heading', ['date' => $demo['date']->translatedFormat('l j F')]) }}</h2>
            </div>

            {{-- No action or method: nothing here is sent anywhere. --}}
            <form data-teos-marking-form onsubmit="return false">
                <div class="teos-marking-search">
                    <label for="mark-search" class="form-label">{{ __('attendance.today.search') }}</label>
                    <input type="search" id="mark-search" class="form-control" placeholder="{{ __('attendance.today.search_placeholder') }}" autocomplete="off" role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="mark-results" data-no-match="{{ __('attendance.today.no_match') }}">
                    <ul id="mark-results" class="teos-marking-results" role="listbox" aria-label="{{ __('attendance.today.search') }}" data-teos-marking-results>
                        @foreach ($learners as $learner)
                            <li role="option" tabindex="-1" data-teos-marking-learner="{{ $learner->id }}" data-name="{{ $learner->full_name }}" data-search="{{ mb_strtolower($learner->full_name.' '.$learner->admission_number) }}">
                                <span class="fw-semibold">{{ $learner->full_name }}</span>
                                <span class="teos-marking-adm">{{ $learner->admission_number }}</span>
                            </li>
                        @endforeach
                    </ul>
                    <p class="teos-marking-nomatch" data-teos-marking-nomatch hidden></p>
                </div>

                <div class="teos-marking-list-head">
                    <h3 class="teos-marking-label">{{ __('attendance.today.absent_list') }}</h3>
                    <p class="teos-marking-help">{{ __('attendance.today.chip_help') }}</p>
                </div>
                <ul class="teos-marking-chips" data-teos-marking-chips data-statuses="{{ json_encode(collect(['absent', 'late', 'excused'])->mapWithKeys(fn ($value) => [$value => [\App\Enums\AttendanceStatus::from($value)->letter(), \App\Enums\AttendanceStatus::from($value)->label()]])) }}" aria-live="polite"></ul>
                <p class="teos-marking-nobody" data-teos-marking-nobody>{{ __('attendance.today.nobody') }}</p>

                <p class="teos-marking-summary" data-teos-marking-summary data-total="{{ $learners->count() }}" data-template="{{ __('attendance.today.summary') }}" aria-live="polite">
                    {{ __('attendance.today.summary', ['present' => $learners->count(), 'absent' => 0, 'late' => 0, 'excused' => 0]) }}
                </p>

                <div class="teos-marking-actions">
                    <a href="{{ route('signup') }}" class="btn btn-primary" data-teos-sheet-open="teos-demo-signup"><x-icon name="check" :size="18" />{{ __('site.demo.save_register') }}</a>
                    <a href="{{ route('signup') }}" class="btn btn-soft-success" data-teos-sheet-open="teos-demo-signup"><x-icon name="success" :size="18" />{{ __('attendance.today.everyone') }}</a>
                </div>

                <template data-teos-marking-chip-template>
                    @include('attendance.partials.mark-chip', ['learner' => null, 'status' => \App\Enums\AttendanceStatus::Absent])
                </template>
            </form>
        </section>

        <section class="teos-card teos-book-card" aria-labelledby="book-title">
            <h2 id="book-title" class="visually-hidden">{{ __('attendance.book.title') }}</h2>
            @include('attendance.partials.book-head', ['keeper' => $demo['keeper'], 'school' => $demo['school']])
            <p class="teos-book-nav"><span class="teos-book-nav-label">{{ __('attendance.book.weeks', ['from' => 5, 'to' => 8]) }}</span></p>
            @include('attendance.partials.book-grid', ['interactive' => false])
            <p class="teos-book-key">{{ __('attendance.book.key') }}</p>
        </section>
    </div>
@endsection
