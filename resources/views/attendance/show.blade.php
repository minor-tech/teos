{{-- resources/views/attendance/show.blade.php --}}
{{-- One class, one day. Everyone starts present; tap only the exceptions, then save (the button stays in thumb
     reach). If the save fails, the marks stay on screen with "Try again" (safe form). --}}
@extends('layouts.app')

@section('title', __('attendance.register_title', ['class' => $class->name]))

@section('content')
    <x-page-header
        :title="__('attendance.register_title', ['class' => $class->name])"
        :back="route('attendance.index')"
        :back-label="__('attendance.back')"
        :subtitle="$register ? __('attendance.marked_by', ['name' => $register->markedBy?->name, 'time' => $register->marked_at->format('j M, H:i')]) : null"
        :compact-actions="true"
    >
        <x-slot:actions>
            <x-button variant="outline-secondary" :href="route('attendance.summary', $class)"><x-icon name="chart-bar" :size="18" />{{ __('attendance.totals_link') }}</x-button>
            <x-button variant="outline-secondary" :href="route('attendance.print', $class)"><x-icon name="print" :size="18" />{{ __('attendance.print_link') }}</x-button>
        </x-slot:actions>
    </x-page-header>

    <div class="teos-register-layout">
        <form method="GET" action="{{ route('attendance.show', $class) }}" class="teos-card teos-daypicker">
            <a href="{{ route('attendance.show', [$class, 'date' => $previous->toDateString()]) }}" class="teos-icon-btn" aria-label="{{ __('attendance.previous_day') }}"><x-icon name="back" /></a>
            <div class="teos-daypicker-field">
                <label for="register-date" class="teos-daypicker-label">{{ $date->translatedFormat('l j F Y') }}</label>
                <input type="date" name="date" id="register-date" value="{{ $date->toDateString() }}" max="{{ now()->toDateString() }}" class="form-control" data-teos-submit-on-change aria-label="{{ __('attendance.day') }}">
            </div>
            <a href="{{ route('attendance.show', [$class, 'date' => $next->toDateString()]) }}" class="teos-icon-btn" aria-label="{{ __('attendance.next_day') }}"><x-icon name="next" /></a>
        </form>

        @if ($problem)
            <x-empty-state icon="calendar" :title="$problem" />
        @elseif ($learners->isEmpty())
            <x-empty-state icon="learners" :title="__('attendance.no_learners')">
                <x-button :href="route('learners.import', ['class' => $class->id])"><x-icon name="plus" :size="18" />{{ __('learners.add_many') }}</x-button>
            </x-empty-state>
        @else
            <x-safe-form :action="route('attendance.update', $class)" method="PUT" data-teos-register>
                <input type="hidden" name="date" value="{{ $date->toDateString() }}">
                <x-field-error for="date" class="d-block mb-2" />

                @php
                    $initial = array_count_values(array_map(fn ($learner) => ($marks[$learner->id] ?? \App\Enums\AttendanceStatus::Present)->value, $learners->all()));
                @endphp
                <div class="teos-register-toolbar">
                    <span class="teos-register-counts" aria-live="polite">
                        @foreach ($statuses as $status)
                            <span class="teos-chip teos-chip-{{ $status->value }}" title="{{ $status->label() }}">
                                {{ $status->letter() }} <strong data-teos-register-count="{{ $status->value }}">{{ $initial[$status->value] ?? 0 }}</strong>
                                <span class="visually-hidden">{{ $status->label() }}</span>
                            </span>
                        @endforeach
                    </span>
                    <button type="button" class="btn btn-sm btn-secondary" data-teos-register-all-present><x-icon name="check" :size="16" /><span class="d-none d-sm-inline">{{ __('attendance.all_present') }}</span><span class="d-sm-none">{{ __('attendance.all_present_short') }}</span></button>
                </div>

                <div class="teos-register-list">
                    @foreach ($learners as $learner)
                        @php
                            $currentValue = ($marks[$learner->id] ?? null)?->value ?? \App\Enums\AttendanceStatus::Present->value;
                        @endphp
                        <div class="teos-register-row" role="radiogroup" aria-label="{{ $learner->full_name }}">
                            <span class="teos-register-name">
                                {{ $learner->full_name }}
                                <span class="d-block small text-muted">{{ $learner->admission_number }}</span>
                            </span>
                            <span class="teos-register-choices">
                                @foreach ($statuses as $status)
                                    <input
                                        type="radio"
                                        class="btn-check"
                                        name="marks[{{ $learner->id }}]"
                                        id="mark-{{ $learner->id }}-{{ $status->value }}"
                                        value="{{ $status->value }}"
                                        autocomplete="off"
                                        @checked($currentValue === $status->value)
                                    >
                                    <label class="btn teos-mark teos-mark-{{ $status->value }}" for="mark-{{ $learner->id }}-{{ $status->value }}" title="{{ $status->label() }}">
                                        {{ $status->letter() }}<span class="visually-hidden"> {{ $status->label() }}</span>
                                    </label>
                                @endforeach
                            </span>
                            <x-field-error :for="'marks.'.$learner->id" class="d-block w-100" />
                        </div>
                    @endforeach
                </div>

                <div class="teos-sticky-actions">
                    <x-button size="lg" class="w-100">{{ $register ? __('attendance.save_changes') : __('attendance.save') }}</x-button>
                </div>
            </x-safe-form>

            @if (Route::has('scans.create'))
                <a href="{{ route('scans.create', ['kind' => 'register', 'class' => $class->id, 'date' => $date->toDateString()]) }}" class="teos-list-row teos-list-row-inline mt-3">
                    <span class="teos-list-row-lead"><span class="teos-list-row-icon"><x-icon name="camera" /></span><span class="fw-semibold">{{ __('attendance.scan_link') }}</span></span>
                </a>
            @endif
        @endif

        @if ($changes->isNotEmpty())
            <section class="teos-card mt-3" aria-labelledby="changes-title">
                <h2 id="changes-title" class="teos-card-title mb-2">{{ __('attendance.changes_title') }}</h2>
                <ul class="list-unstyled small mb-0">
                    @foreach ($changes as $change)
                        <li class="py-1">{{ __('attendance.change_line', [
                            'learner' => $change->learner?->full_name,
                            'from' => $change->from_status?->label() ?? '—',
                            'to' => $change->to_status->label(),
                            'name' => $change->user?->name,
                            'time' => $change->created_at->format('j M, H:i'),
                        ]) }}</li>
                    @endforeach
                </ul>
            </section>
        @endif
    </div>
@endsection
