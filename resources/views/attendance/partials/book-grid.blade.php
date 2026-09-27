{{-- resources/views/attendance/partials/book-grid.blade.php --}}
{{-- The register grid, like the paper book: S/N, NAME, then four weeks of M T W T F and a TOTAL (days present),
     one row per learner, and a row of the number present each day. Marks show only on days that were saved:
     ✓ present, A absent, L late, E excused. Unmarked school days stay blank ("not marked"), days after today
     are blank, and days outside the term or in the half-term break are grey.
     $interactive: on screen, a marked cell opens the "change the mark" sheet and an unmarked day links to marking
     it; on paper nothing is clickable. --}}
@php
    $interactive ??= false;
    $firstWeek = $grid['weeks'][0]['number'];
    $lastWeek = $grid['weeks'][count($grid['weeks']) - 1]['number'];
    $letters = __('attendance.book.day_letters');
@endphp
<div class="teos-book-scroll" tabindex="0" role="region" aria-label="{{ __('attendance.book.grid_label', ['register' => $register->title(), 'from' => $firstWeek, 'to' => $lastWeek]) }}">
    <table class="teos-book">
        <thead>
            <tr>
                <th scope="col" rowspan="2" class="teos-book-sn">{{ __('attendance.print.sn') }}</th>
                <th scope="col" rowspan="2" class="teos-book-name">{{ __('attendance.print.name') }}</th>
                @foreach ($grid['weeks'] as $week)
                    <th scope="colgroup" colspan="6" class="teos-book-week">{{ __('attendance.print.week', ['number' => $week['number']]) }}</th>
                @endforeach
            </tr>
            <tr>
                @foreach ($grid['weeks'] as $week)
                    @foreach ($week['days'] as $index => $day)
                        <th scope="col" @class(['teos-book-day', 'is-out' => $day['state'] === 'out', 'is-today' => $day['today']]) title="{{ $day['date']->translatedFormat('l j F') }}">
                            <span aria-hidden="true">{{ $letters[$index] }}</span>
                            <span class="teos-book-date">{{ $day['date']->format('j') }}</span>
                            <span class="visually-hidden">{{ $day['date']->translatedFormat('l j F') }}</span>
                        </th>
                    @endforeach
                    <th scope="col" class="teos-book-total">{{ __('attendance.print.total') }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse ($grid['learners'] as $learner)
                <tr>
                    <td class="teos-book-sn">{{ $loop->iteration }}</td>
                    <th scope="row" class="teos-book-name">{{ $learner->full_name }}</th>
                    @foreach ($grid['weeks'] as $week)
                        @foreach ($week['days'] as $day)
                            @php
                                $key = $day['date']->toDateString();
                                $status = $grid['marks'][$key][$learner->id] ?? null;
                            @endphp
                            @if ($day['state'] === 'out')
                                <td @class(['teos-book-cell', 'is-out', 'is-today' => $day['today']])><span class="visually-hidden">{{ __('attendance.book.not_school_day') }}</span></td>
                            @elseif ($day['marked'])
                                <td @class(['teos-book-cell', 'is-today' => $day['today'], 'is-'.$status?->value => $status !== null])>
                                    @if ($interactive && $day['editable'] && $status !== null)
                                        <button
                                            type="button"
                                            class="teos-book-mark"
                                            data-teos-cell
                                            data-learner="{{ $learner->id }}"
                                            data-name="{{ $learner->full_name }}"
                                            data-date="{{ $key }}"
                                            data-day="{{ $day['date']->translatedFormat('l j F') }}"
                                            data-status="{{ $status->value }}"
                                            aria-haspopup="dialog"
                                        ><span aria-hidden="true">{{ $status?->symbol() }}</span><span class="visually-hidden">{{ $learner->full_name }}, {{ $day['date']->translatedFormat('l j F') }}: {{ $status->label() }}</span></button>
                                    @else
                                        <span aria-hidden="true">{{ $status?->symbol() }}</span>
                                        @if ($status)
                                            <span class="visually-hidden">{{ $status->label() }}</span>
                                        @endif
                                    @endif
                                </td>
                            @elseif ($day['state'] === 'open')
                                <td @class(['teos-book-cell', 'is-unmarked', 'is-today' => $day['today']]) title="{{ __('attendance.book.not_marked') }}">
                                    @if ($interactive && $day['editable'] && ! $day['today'])
                                        <a href="{{ route('attendance.show', $register->params(['date' => $key, 'block' => $grid['block']])) }}#mark-today" class="teos-book-mark" title="{{ __('attendance.book.not_marked_tap') }}"><span class="visually-hidden">{{ $learner->full_name }}, {{ $day['date']->translatedFormat('l j F') }}: {{ __('attendance.book.not_marked_tap') }}</span></a>
                                    @else
                                        <span class="visually-hidden">{{ __('attendance.book.not_marked') }}</span>
                                    @endif
                                </td>
                            @else
                                <td @class(['teos-book-cell', 'is-today' => $day['today']])></td>
                            @endif
                        @endforeach
                        <td class="teos-book-total">{{ $grid['week_totals'][$learner->id][$week['number']] ?? '' }}</td>
                    @endforeach
                </tr>
            @empty
                <tr>
                    <td colspan="{{ 2 + count($grid['weeks']) * 6 }}" class="teos-book-empty">{{ __('attendance.book.no_learners') }}</td>
                </tr>
            @endforelse
        </tbody>
        @if ($grid['learners']->isNotEmpty())
            <tfoot>
                <tr>
                    <td class="teos-book-sn"></td>
                    <th scope="row" class="teos-book-name">{{ __('attendance.book.present_row') }}</th>
                    @foreach ($grid['weeks'] as $week)
                        @foreach ($week['days'] as $day)
                            <td @class(['teos-book-cell', 'is-out' => $day['state'] === 'out', 'is-today' => $day['today']])>{{ $grid['day_totals'][$day['date']->toDateString()] ?? '' }}</td>
                        @endforeach
                        <td class="teos-book-total"></td>
                    @endforeach
                </tr>
            </tfoot>
        @endif
    </table>
</div>
