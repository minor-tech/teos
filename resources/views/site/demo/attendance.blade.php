{{-- resources/views/site/demo/attendance.blade.php --}}
{{-- Demo register: the real one-tap register (tapping works, counts update); Save opens the sign-up sheet. --}}
@extends('layouts.demo')

@section('title', __('site.demo.attendance'))

@section('content')
    @php
        $statuses = \App\Enums\AttendanceStatus::cases();
        $initial = array_count_values(array_column($register['learners'], 'status'));
    @endphp

    <x-page-header :title="__('attendance.register_title', ['class' => $register['class']])" :subtitle="$register['date']" />

    <div class="teos-register-layout">
        {{-- No action or method: nothing here is sent anywhere. --}}
        <form data-teos-register onsubmit="return false">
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
                @foreach ($register['learners'] as $learner)
                    <div class="teos-register-row" role="radiogroup" aria-label="{{ $learner['name'] }}">
                        <span class="teos-register-name">
                            {{ $learner['name'] }}
                            <span class="d-block small text-muted">{{ $learner['admission'] }}</span>
                        </span>
                        <span class="teos-register-choices">
                            @foreach ($statuses as $status)
                                <input type="radio" class="btn-check" name="demo-marks-{{ $learner['id'] }}" id="demo-mark-{{ $learner['id'] }}-{{ $status->value }}" value="{{ $status->value }}" autocomplete="off" @checked($learner['status'] === $status->value)>
                                <label class="btn teos-mark teos-mark-{{ $status->value }}" for="demo-mark-{{ $learner['id'] }}-{{ $status->value }}" title="{{ $status->label() }}">{{ $status->letter() }}<span class="visually-hidden"> {{ $status->label() }}</span></label>
                            @endforeach
                        </span>
                    </div>
                @endforeach
            </div>

            <div class="teos-sticky-actions">
                <a href="{{ route('signup') }}" class="btn btn-lg btn-primary w-100" data-teos-sheet-open="teos-demo-signup">{{ __('site.demo.save_register') }}</a>
            </div>
        </form>
    </div>
@endsection
