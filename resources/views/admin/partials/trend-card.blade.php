{{-- resources/views/admin/partials/trend-card.blade.php --}}
{{-- One console chart: a title, one line that says what it shows, the chart, and the same numbers as a table.
     $id, $title, $insight, $chart (see resources/js/shared/charts.js), $labels, $series: [label => values] --}}
<section class="teos-card" aria-labelledby="{{ $id }}">
    <div class="teos-card-head">
        <div>
            <h2 id="{{ $id }}" class="teos-card-title">{{ $title }}</h2>
            <p class="teos-card-subtitle">{{ $insight }}</p>
        </div>
    </div>
    <div class="teos-chart teos-chart-short">
        <canvas data-teos-chart="{{ json_encode($chart) }}" role="img" aria-label="{{ $title }}. {{ $insight }}"></canvas>
    </div>
    @if (count($series) > 1)
        <ul class="teos-legend">
            @foreach (array_keys($series) as $index => $label)
                <li><span @class(['teos-legend-dot', 'is-green' => $index > 0])></span>{{ $label }}</li>
            @endforeach
        </ul>
    @endif
    <details class="teos-chart-table">
        <summary>{{ __('today.week.table') }}</summary>
        <table class="table table-sm">
            <thead>
                <tr>
                    <th scope="col">{{ __('admin.trends.week') }}</th>
                    @foreach (array_keys($series) as $label)
                        <th scope="col" class="text-end">{{ $label }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach ($labels as $index => $label)
                    <tr>
                        <th scope="row">{{ $label }}</th>
                        @foreach ($series as $values)
                            <td class="text-end">{{ $values[$index] ?? '–' }}</td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    </details>
</section>
