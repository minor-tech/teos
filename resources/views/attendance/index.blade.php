{{-- resources/views/attendance/index.blade.php --}}
{{-- The registers this teacher keeps (the Class register of their class, then one per class and learning area they
     teach), each with today's state and the register one tap away. A school admin also sees every class register. --}}
@extends('layouts.app')

@section('title', __('attendance.title'))

@section('content')
    <x-page-header :title="__('attendance.title')" :subtitle="now()->translatedFormat('l j F')" />

    @if ($todayProblem)
        <x-alert type="info">{{ $todayProblem }}</x-alert>
    @endif

    @if ($registers->isEmpty() && $others->isEmpty())
        <x-empty-state icon="attendance" :title="__('attendance.no_classes')" :text="__('attendance.no_classes_help')">
            <x-button :href="route('assignments.create')">{{ __('timetable.choose_teaching') }}</x-button>
        </x-empty-state>
    @endif

    @foreach ([[__('attendance.my_registers'), $registers, null], [__('attendance.school_registers'), $others, __('attendance.school_registers_help')]] as [$heading, $list, $help])
        @if ($list->isNotEmpty())
            <section class="mb-4" aria-label="{{ $heading }}">
                @if ($others->isNotEmpty())
                    <h2 class="teos-section-title">{{ $heading }}</h2>
                @endif
                @if ($help)
                    <p class="small text-muted">{{ $help }}</p>
                @endif
                <div class="teos-class-grid">
                    @foreach ($list as $register)
                        @php
                            $isMarked = isset($marked[$register->class->id.'-'.($register->area?->id ?? 0)]);
                        @endphp
                        <article class="teos-class-card">
                            <div class="teos-class-card-head">
                                <span class="teos-todo-icon {{ $isMarked ? 'is-green' : ($todayProblem ? '' : 'is-warning') }}"><x-icon name="{{ $isMarked ? 'success' : ($register->isClassRegister() ? 'attendance' : 'curriculum') }}" :size="20" /></span>
                                <div class="min-w-0">
                                    <h3 class="teos-card-title">{{ $register->class->name }}</h3>
                                    <p class="teos-card-subtitle">{{ $register->areaName() }}</p>
                                </div>
                                @if ($isMarked)
                                    <span class="badge text-bg-success">{{ __('attendance.marked') }}</span>
                                @elseif (! $todayProblem)
                                    <span class="badge text-bg-warning">{{ __('attendance.not_marked') }}</span>
                                @endif
                            </div>
                            <div class="teos-class-card-actions">
                                <a href="{{ route('attendance.show', $register->params()) }}" @class(['btn', 'btn-primary' => ! $isMarked && ! $todayProblem, 'btn-outline-secondary' => $isMarked || $todayProblem])>
                                    {{ $isMarked || $todayProblem ? __('attendance.open_register') : __('attendance.mark') }}
                                </a>
                                <a href="{{ route('attendance.summary', $register->params()) }}" class="btn btn-ghost"><x-icon name="chart-bar" :size="18" />{{ __('attendance.totals_link') }}</a>
                                <a href="{{ route('attendance.print', $register->params()) }}" class="btn btn-ghost" aria-label="{{ __('attendance.print.button') }}: {{ $register->title() }}"><x-icon name="print" :size="18" /><span class="d-none d-sm-inline" aria-hidden="true">{{ __('attendance.print_link') }}</span></a>
                            </div>
                        </article>
                    @endforeach
                </div>
            </section>
        @endif
    @endforeach
@endsection
