{{-- resources/views/attendance/show.blade.php --}}
{{-- One class, one day. Everyone starts present; tap only the exceptions, then save.
     If the save fails, the marks stay on screen with "Try again" (safe form). --}}
@extends('layouts.app')

@section('title', __('attendance.register_title', ['class' => $class->name]))

@section('content')
    <div class="teos-narrow">
        <p class="mb-1"><a href="{{ route('attendance.index') }}">{{ __('attendance.back') }}</a></p>
        <h1 class="teos-page-title">{{ __('attendance.register_title', ['class' => $class->name]) }}</h1>

        <form method="GET" action="{{ route('attendance.show', $class) }}" class="d-flex align-items-end gap-2 mb-3">
            <a href="{{ route('attendance.show', [$class, 'date' => $previous->toDateString()]) }}" class="btn btn-outline-secondary" aria-label="{{ __('attendance.previous_day') }}">‹</a>
            <div class="flex-grow-1">
                <label for="register-date" class="form-label small mb-0">{{ __('attendance.day') }}</label>
                <input type="date" name="date" id="register-date" value="{{ $date->toDateString() }}" max="{{ now()->toDateString() }}" class="form-control" data-teos-submit-on-change>
            </div>
            <a href="{{ route('attendance.show', [$class, 'date' => $next->toDateString()]) }}" class="btn btn-outline-secondary" aria-label="{{ __('attendance.next_day') }}">›</a>
        </form>

        <p class="fw-semibold">{{ $date->translatedFormat('l j F Y') }}</p>

        @if ($register)
            <p class="small text-muted">{{ __('attendance.marked_by', ['name' => $register->markedBy?->name, 'time' => $register->marked_at->format('j M, H:i')]) }}</p>
        @endif

        @if ($problem)
            <x-alert type="info">{{ $problem }}</x-alert>
        @elseif ($learners->isEmpty())
            <x-empty-state :title="__('attendance.no_learners')">
                <div class="d-grid"><x-button :href="route('learners.import', ['class' => $class->id])">{{ __('learners.add_many') }}</x-button></div>
            </x-empty-state>
        @else
            <x-safe-form :action="route('attendance.update', $class)" method="PUT" data-teos-register>
                <input type="hidden" name="date" value="{{ $date->toDateString() }}">
                <x-field-error for="date" class="d-block mb-2" />

                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                    <button type="button" class="btn btn-outline-primary btn-sm" data-teos-register-all-present>{{ __('attendance.all_present') }}</button>
                    @php
                        $initial = array_count_values(array_map(fn ($learner) => ($marks[$learner->id] ?? \App\Enums\AttendanceStatus::Present)->value, $learners->all()));
                    @endphp
                    <span class="small" aria-live="polite">
                        @foreach ($statuses as $status)
                            <span class="me-2">{{ $status->letter() }} <strong data-teos-register-count="{{ $status->value }}">{{ $initial[$status->value] ?? 0 }}</strong></span>
                        @endforeach
                    </span>
                </div>

                @foreach ($learners as $learner)
                    @php
                        $current = $marks[$learner->id] ?? null;
                        $currentValue = $current?->value ?? \App\Enums\AttendanceStatus::Present->value;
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
                                <label class="btn btn-sm teos-mark teos-mark-{{ $status->value }}" for="mark-{{ $learner->id }}-{{ $status->value }}" title="{{ $status->label() }}">
                                    {{ $status->letter() }}<span class="visually-hidden"> {{ $status->label() }}</span>
                                </label>
                            @endforeach
                        </span>
                        <x-field-error :for="'marks.'.$learner->id" class="d-block w-100" />
                    </div>
                @endforeach

                <div class="teos-sticky-actions d-grid"><x-button>{{ $register ? __('attendance.save_changes') : __('attendance.save') }}</x-button></div>
            </x-safe-form>

            @if (Route::has('scans.create'))
                <p class="small mt-3"><a href="{{ route('scans.create', ['kind' => 'register', 'class' => $class->id, 'date' => $date->toDateString()]) }}">{{ __('attendance.scan_link') }}</a></p>
            @endif
        @endif

        @if ($changes->isNotEmpty())
            <h2 class="h6 mt-4">{{ __('attendance.changes_title') }}</h2>
            <ul class="list-unstyled small">
                @foreach ($changes as $change)
                    <li>{{ __('attendance.change_line', [
                        'learner' => $change->learner?->full_name,
                        'from' => $change->from_status?->label() ?? '—',
                        'to' => $change->to_status->label(),
                        'name' => $change->user?->name,
                        'time' => $change->created_at->format('j M, H:i'),
                    ]) }}</li>
                @endforeach
            </ul>
        @endif
    </div>
@endsection
