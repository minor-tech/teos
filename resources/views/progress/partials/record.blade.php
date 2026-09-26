{{-- resources/views/progress/partials/record.blade.php --}}
{{-- A learner's record for the year: attendance, then per learning area the strand levels and marks. Shared by the screen and the print. --}}
@php
    $attendance = $progress['attendance'];
@endphp

<section class="mb-3">
    <h2 class="h6">{{ __('progress.attendance', ['year' => $progress['year']]) }}</h2>
    @if ($attendance['marked'] === 0)
        <p class="small text-muted">{{ __('progress.no_attendance') }}</p>
    @else
        <p class="mb-0">
            <strong>{{ __('progress.rate', ['rate' => $attendance['rate']]) }}</strong>
            · {{ __('progress.attendance_counts', $attendance) }}
        </p>
    @endif
</section>

@forelse ($progress['areas'] as $row)
    <section class="teos-progress-area mb-3">
        <h2 class="h6 d-flex justify-content-between gap-2">
            <span>{{ $row['area']->name }}</span>
            @if ($row['falling'])
                <span class="badge text-bg-danger">{{ __('progress.falling_badge') }}</span>
            @endif
        </h2>

        @if ($row['strands'] !== [])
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

        @if ($row['marks'] !== [])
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
                            <td>{{ $mark['assessment']->name }} <span class="small text-muted">{{ $mark['assessment']->assessed_on->translatedFormat('j M') }}</span></td>
                            <td class="text-end">{{ $mark['absent'] && $mark['mark'] === null ? __('sba.keying.absent') : ($mark['mark'] !== null ? rtrim(rtrim(number_format($mark['mark'], 2, '.', ''), '0'), '.').'/'.$mark['assessment']->out_of : '–') }}</td>
                            <td class="text-end">{{ $mark['percent'] ?? '' }}</td>
                            <td class="text-end">{{ $mark['level']?->value }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </section>
@empty
    <p class="text-muted">{{ __('progress.no_learner_results') }}</p>
@endforelse

@if ($progress['sample_mapping'] && $progress['areas'] !== [])
    <p class="small text-muted">{{ __('assessments.sample_mapping') }}</p>
@endif
