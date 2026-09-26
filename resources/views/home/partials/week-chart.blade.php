{{-- resources/views/home/partials/week-chart.blade.php --}}
{{-- This week's attendance against last week's, Monday to Friday: a bar chart with a title that says the
     insight, a dot legend, and the same numbers as a table (for screen readers and "view as table"). --}}
@php
    $thisDays = array_values(array_filter($week['this'], fn ($value) => $value !== null));
    $lastDays = array_values(array_filter($week['last'], fn ($value) => $value !== null));
    $thisAverage = $thisDays ? (int) round(array_sum($thisDays) / count($thisDays)) : null;
    $lastAverage = $lastDays ? (int) round(array_sum($lastDays) / count($lastDays)) : null;
    $insight = match (true) {
        $thisAverage === null => null,
        $lastAverage === null => __('today.week.insight_first', ['rate' => $thisAverage]),
        $thisAverage === $lastAverage => __('today.week.insight_flat', ['rate' => $thisAverage]),
        default => __('today.week.insight', [
            'rate' => $thisAverage,
            'change' => $thisAverage > $lastAverage
                ? __('today.week.up', ['points' => $thisAverage - $lastAverage])
                : __('today.week.down', ['points' => $lastAverage - $thisAverage]),
        ]),
    };
    $chart = [
        'type' => 'bars',
        'unit' => '%',
        'max' => 100,
        'labels' => $week['days'],
        'series' => [
            ['label' => __('today.week.this'), 'data' => $week['this'], 'tone' => 'primary'],
            ['label' => __('today.week.last'), 'data' => $week['last'], 'tone' => 'muted'],
        ],
    ];
@endphp

<section class="teos-card" aria-labelledby="week-title">
    <div class="teos-card-head">
        <div>
            <h2 id="week-title" class="teos-card-title">{{ __('today.week.title') }}</h2>
            <p class="teos-card-subtitle">{{ $insight ?? __('today.week.empty') }}</p>
        </div>
        <a href="{{ $weekLink ?? route('attendance.index') }}" class="btn btn-sm btn-outline-secondary">{{ __('attendance.nav') }}</a>
    </div>

    @if ($thisAverage !== null || $lastAverage !== null)
        <div class="teos-chart">
            <canvas data-teos-chart="{{ json_encode($chart) }}" role="img" aria-label="{{ __('today.week.title') }}. {{ $insight }}"></canvas>
        </div>
        <ul class="teos-legend">
            <li><span class="teos-legend-dot is-primary"></span>{{ __('today.week.this') }}</li>
            <li><span class="teos-legend-dot is-muted"></span>{{ __('today.week.last') }}</li>
        </ul>
        <details class="teos-chart-table">
            <summary>{{ __('today.week.table') }}</summary>
            <table class="table table-sm">
                <thead><tr><th scope="col">{{ __('today.week.day') }}</th><th scope="col">{{ __('today.week.this') }}</th><th scope="col">{{ __('today.week.last') }}</th></tr></thead>
                <tbody>
                    @foreach ($week['days'] as $index => $day)
                        <tr><th scope="row">{{ $day }}</th><td>{{ $week['this'][$index] !== null ? $week['this'][$index].'%' : '–' }}</td><td>{{ $week['last'][$index] !== null ? $week['last'][$index].'%' : '–' }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </details>
    @else
        <div class="teos-chart-empty">
            <x-icon name="chart-bar" :size="28" />
            <span>{{ __('today.week.empty') }}</span>
        </div>
    @endif
</section>
