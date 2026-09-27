{{-- resources/views/attendance/partials/mark-today.blade.php --}}
{{-- Marking a day (today, or a past school day never marked): search a learner, tap to add them to the absent
     list (A), tap a chip to switch A → L → E, ✕ to remove. "Save register" marks everyone not on the list present;
     "Everyone is present" saves an empty list in one tap. Both are safe forms: if saving fails, the list stays on
     screen with "Try again". Without JavaScript the search list shows every learner with a checkbox (A). --}}
@php
    $counts = ['present' => $learners->count(), 'absent' => 0, 'late' => 0, 'excused' => 0];
    foreach ($exceptions as $status) {
        $counts[$status]++;
        $counts['present']--;
    }
    $byId = $learners->keyBy('id');
    $dateLabel = $date->translatedFormat('l j F');
@endphp
<section class="teos-card teos-marking" id="mark-today" aria-labelledby="mark-title">
    <div class="teos-card-head">
        <div>
            <h2 id="mark-title" class="teos-card-title">{{ $isToday ? __('attendance.today.heading', ['date' => $dateLabel]) : __('attendance.today.heading_day', ['date' => $dateLabel]) }}</h2>
            @if ($day)
                <p class="teos-card-subtitle">{{ __('attendance.marked_by', ['name' => $day->markedBy?->name, 'time' => $day->marked_at->format('H:i')]) }}</p>
            @endif
        </div>
        @unless ($isToday)
            <a href="{{ route('attendance.show', $register->params(['block' => $grid['block']])) }}" class="btn btn-sm btn-outline-secondary">{{ __('attendance.today.back_to_today') }}</a>
        @endunless
    </div>

    @if ($problem)
        <div class="teos-marking-closed">
            <span class="teos-todo-icon"><x-icon name="calendar" :size="20" /></span>
            <span>{{ $problem }}</span>
        </div>
    @elseif ($learners->isEmpty())
        <x-empty-state icon="learners" :title="__('attendance.no_learners')">
            <x-button :href="route('learners.import', ['class' => $register->class->id])"><x-icon name="plus" :size="18" />{{ __('learners.add_many') }}</x-button>
        </x-empty-state>
    @else
        <x-safe-form :action="route('attendance.update', $register->params())" method="PUT" data-teos-marking-form>
            <input type="hidden" name="date" value="{{ $date->toDateString() }}">
            <input type="hidden" name="block" value="{{ $grid['block'] }}">
            <x-field-error for="date" class="d-block mb-2" />

            <div class="teos-marking-search" data-teos-marking-search>
                <label for="mark-search" class="form-label">{{ __('attendance.today.search') }}</label>
                <input
                    type="search"
                    id="mark-search"
                    class="form-control"
                    placeholder="{{ __('attendance.today.search_placeholder') }}"
                    autocomplete="off"
                    role="combobox"
                    aria-autocomplete="list"
                    aria-expanded="false"
                    aria-controls="mark-results"
                    data-no-match="{{ __('attendance.today.no_match') }}"
                >
                {{-- Every learner, filtered as the teacher types (a class is at most a few dozen rows). --}}
                <ul id="mark-results" class="teos-marking-results" role="listbox" aria-label="{{ __('attendance.today.search') }}" data-teos-marking-results>
                    @foreach ($learners as $learner)
                        <li
                            role="option"
                            tabindex="-1"
                            data-teos-marking-learner="{{ $learner->id }}"
                            data-name="{{ $learner->full_name }}"
                            data-search="{{ mb_strtolower(trim($learner->first_name.' '.$learner->middle_name.' '.$learner->last_name.' '.$learner->admission_number)) }}"
                        >
                            {{-- Without JavaScript: a plain checkbox per learner (checked = absent). --}}
                            <input type="checkbox" class="form-check-input teos-marking-nojs" name="marks[{{ $learner->id }}]" value="absent" id="mark-nojs-{{ $learner->id }}" @checked(($exceptions[$learner->id] ?? null) === 'absent')>
                            <label for="mark-nojs-{{ $learner->id }}" class="fw-semibold">{{ $learner->full_name }}</label>
                            <span class="teos-marking-adm">{{ $learner->admission_number }}</span>
                        </li>
                    @endforeach
                </ul>
                <p class="teos-marking-nomatch" data-teos-marking-nomatch hidden></p>
            </div>

            <div class="teos-marking-list-head">
                <h3 class="teos-marking-label">{{ $isToday ? __('attendance.today.absent_list') : __('attendance.today.absent_list_day') }}</h3>
                <p class="teos-marking-help">{{ __('attendance.today.chip_help') }}</p>
            </div>
            <ul
                class="teos-marking-chips"
                data-teos-marking-chips
                data-statuses="{{ json_encode(collect(['absent', 'late', 'excused'])->mapWithKeys(fn ($value) => [$value => [\App\Enums\AttendanceStatus::from($value)->letter(), \App\Enums\AttendanceStatus::from($value)->label()]])) }}"
                aria-live="polite"
            >
                @foreach ($exceptions as $learnerId => $status)
                    @if ($byId->has($learnerId))
                        @include('attendance.partials.mark-chip', ['learner' => $byId[$learnerId], 'status' => \App\Enums\AttendanceStatus::from($status)])
                    @endif
                @endforeach
            </ul>
            <p class="teos-marking-nobody" data-teos-marking-nobody @if ($exceptions !== []) hidden @endif>{{ __('attendance.today.nobody') }}</p>

            <p class="teos-marking-summary" data-teos-marking-summary data-total="{{ $learners->count() }}" data-template="{{ __('attendance.today.summary') }}" aria-live="polite">
                {{ __('attendance.today.summary', $counts) }}
            </p>

            <div class="teos-marking-actions">
                <x-button><x-icon name="check" :size="18" />{{ __('attendance.today.save') }}</x-button>
                {{-- Belongs to the small form below: nothing on the list is sent, so everyone is present. --}}
                <button type="submit" form="teos-everyone-form" class="btn btn-soft-success"><x-icon name="success" :size="18" />{{ __('attendance.today.everyone') }}</button>
            </div>
        </x-safe-form>

        <x-safe-form :action="route('attendance.update', $register->params())" method="PUT" id="teos-everyone-form" class="teos-marking-everyone">
            <input type="hidden" name="date" value="{{ $date->toDateString() }}">
            <input type="hidden" name="block" value="{{ $grid['block'] }}">
        </x-safe-form>

        <template data-teos-marking-chip-template>
            @include('attendance.partials.mark-chip', ['learner' => null, 'status' => \App\Enums\AttendanceStatus::Absent])
        </template>
    @endif
</section>
