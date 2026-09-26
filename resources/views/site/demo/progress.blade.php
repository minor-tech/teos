{{-- resources/views/site/demo/progress.blade.php --}}
{{-- Demo learner progress: attendance, levels by strand (with the trend), marks over time against the class. --}}
@extends('layouts.demo')

@section('title', __('site.demo.progress'))

@section('content')
    @php
        $chart = [
            'type' => 'line', 'max' => 100,
            'labels' => $learner['marks']['labels'],
            'series' => [
                ['label' => __('site.demo.learner'), 'data' => $learner['marks']['learner'], 'tone' => 'primary'],
                ['label' => __('site.demo.class_average'), 'data' => $learner['marks']['class'], 'tone' => 'muted'],
            ],
        ];
    @endphp

    <x-page-header :title="$learner['name']" :subtitle="$learner['admission'].' · '.$learner['class'].' · '.__('site.demo.progress_intro')" />

    <div class="teos-stat-grid mb-4">
        <div class="teos-stat-card">
            <span class="teos-stat-top"><span class="teos-stat-label">{{ __('site.demo.attendance_title') }}</span><span class="teos-stat-icon"><x-icon name="attendance" :size="18" /></span></span>
            <span class="teos-stat-value">{{ $learner['attendance']['rate'] }}%</span>
            <span class="teos-stat-note">{{ __('site.demo.attendance_value', ['present' => $learner['attendance']['present'], 'days' => $learner['attendance']['days']]) }}</span>
        </div>
        <div class="teos-stat-card">
            <span class="teos-stat-top"><span class="teos-stat-label">{{ __('site.demo.marks_title') }}</span><span class="teos-stat-icon"><x-icon name="chart-line" :size="18" /></span></span>
            <span class="teos-stat-value">{{ last($learner['marks']['learner']) }}%</span>
            <span class="teos-stat-note">{{ last($learner['marks']['labels']) }}</span>
        </div>
    </div>

    <div class="teos-columns">
        <section class="teos-card" aria-labelledby="levels-title">
            <div class="teos-card-head">
                <h2 id="levels-title" class="teos-card-title">{{ __('site.demo.levels_title') }}</h2>
            </div>
            <ul class="teos-rows">
                @foreach ($learner['strands'] as $strand)
                    @php
                        [$first, $last] = [$strand['trend'][0], last($strand['trend'])];
                        $trend = $last > $first ? ['up', 'chart-line', 'text-success'] : ($last < $first ? ['down', 'falling', 'text-danger'] : ['same', 'minus', 'text-muted']);
                    @endphp
                    <li>
                        <div class="teos-rows-item">
                            <span class="teos-level teos-level-{{ strtolower($strand['level']) }}">{{ $strand['level'] }}</span>
                            <span class="teos-rows-main">
                                <span class="teos-rows-title">{{ $strand['strand'] }}</span>
                                <span class="teos-rows-meta">{{ $strand['area'] }}</span>
                            </span>
                            <span class="small fw-semibold {{ $trend[2] }} d-inline-flex align-items-center gap-1"><x-icon :name="$trend[1]" :size="16" />{{ __('site.demo.trend_'.$trend[0]) }}</span>
                        </div>
                    </li>
                @endforeach
            </ul>
        </section>

        <section class="teos-card" aria-labelledby="marks-title">
            <div class="teos-card-head">
                <div>
                    <h2 id="marks-title" class="teos-card-title">{{ __('site.demo.marks_title') }}</h2>
                    <p class="teos-card-subtitle">{{ __('site.demo.marks_insight') }}</p>
                </div>
            </div>
            <div class="teos-chart">
                <canvas data-teos-chart="{{ json_encode($chart) }}" role="img" aria-label="{{ __('site.demo.marks_title') }}. {{ __('site.demo.marks_insight') }}"></canvas>
            </div>
            <ul class="teos-legend">
                <li><span class="teos-legend-dot is-primary"></span>{{ __('site.demo.learner') }}</li>
                <li><span class="teos-legend-dot is-muted"></span>{{ __('site.demo.class_average') }}</li>
            </ul>
            <details class="teos-chart-table">
                <summary>{{ __('site.demo.view_table') }}</summary>
                <table class="table table-sm">
                    <thead><tr><th scope="col">{{ __('site.demo.test') }}</th><th scope="col">{{ __('site.demo.learner') }}</th><th scope="col">{{ __('site.demo.class_average') }}</th></tr></thead>
                    <tbody>
                        @foreach ($learner['marks']['labels'] as $index => $label)
                            <tr><th scope="row">{{ $label }}</th><td>{{ $learner['marks']['learner'][$index] }}%</td><td>{{ $learner['marks']['class'][$index] }}%</td></tr>
                        @endforeach
                    </tbody>
                </table>
            </details>
        </section>
    </div>
@endsection
