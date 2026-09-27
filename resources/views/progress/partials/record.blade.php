{{-- resources/views/progress/partials/record.blade.php --}}
{{-- A learner's record for the year: attendance, then per learning area the strand levels and marks.
     Shared by the screen ($screen: cards, level chips and a marks chart with the level bands behind it) and the
     print (plain tables). --}}
@php
    $attendance = $progress['attendance'];
    $screen ??= false;
    $mapping = $screen ? \App\Support\Assessment\LevelMapping::for(auth()->user()->school) : null;
@endphp

<section @class(['teos-card mb-4' => $screen, 'mb-3' => ! $screen])>
    <h2 @class(['teos-card-title mb-2' => $screen, 'h6' => ! $screen])>{{ __('progress.attendance', ['year' => $progress['year']]) }}</h2>
    @if ($attendance['marked'] === 0)
        <p class="small text-muted mb-0">{{ __('progress.no_attendance') }}</p>
    @elseif ($screen)
        <div class="d-flex align-items-baseline gap-3 flex-wrap">
            <span class="teos-stat-value">{{ __('progress.rate', ['rate' => $attendance['rate']]) }}</span>
            <span class="small text-muted">{{ __('progress.attendance_counts', $attendance) }}</span>
        </div>
        <div class="progress mt-2" aria-hidden="true"><div class="progress-bar" style="width: {{ $attendance['rate'] }}%"></div></div>
    @else
        <p class="mb-0">
            <strong>{{ __('progress.rate', ['rate' => $attendance['rate']]) }}</strong>
            · {{ __('progress.attendance_counts', $attendance) }}
        </p>
    @endif
</section>

<div @class(['teos-columns' => $screen])>
    @forelse ($progress['areas'] as $row)
        <section @class(['teos-card' => $screen, 'teos-progress-area mb-3' => ! $screen])>
            <h2 @class(['teos-card-title d-flex justify-content-between gap-2 mb-3' => $screen, 'h6 d-flex justify-content-between gap-2' => ! $screen])>
                <span>{{ $row['area']->name }}</span>
                @if ($row['falling'])
                    <span class="badge text-bg-danger">{{ __('progress.falling_badge') }}</span>
                @endif
            </h2>

            @if ($row['strands'] !== [])
                @if ($screen)
                    <ul class="teos-rows mb-3">
                        @foreach ($row['strands'] as $strand)
                            <li>
                                <div class="teos-rows-item">
                                    <span class="teos-rows-main"><span class="teos-rows-title">{{ $strand['strand']->number }} {{ $strand['strand']->name }}</span></span>
                                    <span class="teos-level teos-level-{{ strtolower($strand['level']->value) }}" title="{{ $strand['level']->label() }}">{{ $strand['level']->value }}</span>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <table class="table table-sm mb-2">
                        <tbody>
                            @foreach ($row['strands'] as $strand)
                                <tr>
                                    <td>{{ $strand['strand']->number }} {{ $strand['strand']->name }}</td>
                                    <td class="text-end"><span class="teos-level-text teos-level-text-{{ strtolower($strand['level']->value) }}">{{ $strand['level']->value }}</span></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            @endif

            @if ($row['marks'] !== [])
                @php
                    $percents = collect($row['marks'])->filter(fn ($mark) => $mark['percent'] !== null)->values();
                @endphp
                @if ($screen && $percents->count() >= 2)
                    @php
                        $minimums = $mapping->minimums;
                        $bands = [
                            ['from' => $minimums['EE'], 'to' => 100, 'tone' => 'level-ee'],
                            ['from' => $minimums['ME'], 'to' => $minimums['EE'], 'tone' => 'level-me'],
                            ['from' => $minimums['AE'], 'to' => $minimums['ME'], 'tone' => 'level-ae'],
                            ['from' => 0, 'to' => $minimums['AE'], 'tone' => 'level-be'],
                        ];
                        $chart = [
                            'type' => 'line', 'unit' => '%', 'max' => 100, 'bands' => $bands,
                            'labels' => $percents->map(fn ($mark) => $mark['assessment']->name)->all(),
                            'series' => [['label' => $row['area']->name, 'data' => $percents->pluck('percent')->all(), 'tone' => 'primary']],
                        ];
                    @endphp
                    <p class="teos-card-subtitle mb-2">{{ __('progress.chart_help') }}</p>
                    <div class="teos-chart teos-chart-short mb-2">
                        <canvas data-teos-chart="{{ json_encode($chart) }}" role="img" aria-label="{{ __('progress.chart_label', ['area' => $row['area']->name]) }}"></canvas>
                    </div>
                @endif

                <table class="table table-sm mb-0">
                    <thead>
                        <tr>
                            <th scope="col">{{ __('progress.assessment') }}</th>
                            <th scope="col" class="text-end">{{ __('progress.mark') }}</th>
                            <th scope="col" class="text-end">%</th>
                            <th scope="col" class="text-end">{{ __('progress.level') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($row['marks'] as $mark)
                            <tr>
                                <td>{{ $mark['assessment']->name }} <span class="small text-muted">{{ $mark['assessment']->assessed_on->translatedFormat('j M') }}</span>@if ($screen && isset($progress['exams'][$mark['assessment']->id])) <a href="{{ route('exams.show', $progress['exams'][$mark['assessment']->id]) }}" class="small text-nowrap">{{ __('exams.progress_link') }}</a>@endif</td>
                                <td class="text-end">{{ $mark['absent'] && $mark['mark'] === null ? __('sba.keying.absent') : ($mark['mark'] !== null ? rtrim(rtrim(number_format($mark['mark'], 2, '.', ''), '0'), '.').'/'.$mark['assessment']->out_of : '–') }}</td>
                                <td class="text-end">{{ $mark['percent'] ?? '' }}</td>
                                <td class="text-end">
                                    @if ($screen && $mark['level'])
                                        <span class="teos-level teos-level-{{ strtolower($mark['level']->value) }}">{{ $mark['level']->value }}</span>
                                    @else
                                        {{ $mark['level']?->value }}
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </section>
    @empty
        <p class="text-muted">{{ __('progress.no_learner_results') }}</p>
    @endforelse
</div>

@if ($progress['sample_mapping'] && $progress['areas'] !== [])
    <p class="small text-muted mt-3">{{ __('assessments.sample_mapping') }}</p>
@endif
