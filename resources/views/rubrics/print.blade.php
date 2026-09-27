{{-- resources/views/rubrics/print.blade.php --}}
{{-- A rubric on A4. Blank: criteria x the 4 levels with every descriptor, a line for the learner's name and a tick
     box per level. Filled (for an assessment scored with it): the class sheet, each learner's level per criterion and
     overall, then the rubric itself as the key. --}}
@extends('layouts.print')

@section('title', $rubric->name)
@section('body_class', $assessment ? 'is-portrait' : 'is-landscape')

@section('content')
    <div class="teos-no-print d-flex flex-wrap gap-2 mb-3">
        <a href="{{ $assessment ? route('assessments.results', $assessment) : route('rubrics.edit', $rubric) }}" class="btn btn-outline-secondary btn-sm">{{ __('ui.back') }}</a>
        <button type="button" class="btn btn-primary btn-sm" data-teos-print>{{ __('forms.print') }}</button>
    </div>

    <section class="teos-form-sheet">
        <header class="teos-form-title">
            <p class="teos-form-school">{{ $rubric->school?->name }}</p>
            <h1>{{ $rubric->name }}</h1>
            @if ($rubric->source === 'starter')
                <p class="teos-form-kind">{{ __('rubrics.starter_label') }}</p>
            @endif
        </header>

        @if ($assessment && $results)
            <dl class="teos-form-fields">
                <dt>{{ __('assessments.subject') }}</dt><dd>{{ $assessment->subject() }}</dd>
                <dt>{{ __('assessments.name') }}</dt><dd>{{ $assessment->name }}</dd>
                <dt>{{ __('assessments.date') }}</dt><dd>{{ $assessment->assessed_on->translatedFormat('j M Y') }}</dd>
            </dl>
            <table class="teos-form-table">
                <thead>
                    <tr>
                        <th scope="col">{{ __('rubrics.print_learner') }}</th>
                        @foreach ($rubric->criteria as $criterion)
                            <th scope="col" title="{{ $criterion->name }}">C{{ $loop->iteration }}</th>
                        @endforeach
                        <th scope="col">{{ __('assessments.level') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($results['learners'] as $learner)
                        @php $row = $results['rows'][$learner->id]; @endphp
                        <tr>
                            <td>{{ $learner->full_name }}</td>
                            @foreach ($rubric->criteria as $criterion)
                                <td>{{ ($row['levels'][$criterion->id] ?? null)?->value }}</td>
                            @endforeach
                            <td><strong>{{ $row['level']?->value }}</strong></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @else
            <dl class="teos-form-fields">
                <dt>{{ __('rubrics.print_learner') }}</dt><dd><span class="teos-form-line"></span></dd>
                <dt>{{ __('assessments.date') }}</dt><dd><span class="teos-form-line"></span></dd>
            </dl>
            <p class="small">{{ __('rubrics.print_blank_note') }}</p>
        @endif

        <table class="teos-form-table teos-rubric-table">
            <thead>
                <tr>
                    <th scope="col">{{ __('rubrics.criteria') }}</th>
                    @foreach ($levels as $level)
                        <th scope="col">{{ $level->value }} · {{ $level->label() }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach ($rubric->criteria as $criterion)
                    <tr>
                        <th scope="row">
                            @if ($assessment)C{{ $loop->iteration }} @endif{{ $criterion->name }}
                            @if ($criterion->competency)
                                <span class="d-block small">{{ $competencies[$criterion->competency] ?? '' }}</span>
                            @endif
                        </th>
                        @foreach ($levels as $level)
                            <td>
                                @unless ($assessment)<span class="teos-form-box" aria-hidden="true"></span>@endunless
                                {{ $criterion->descriptors[$level->value] ?? '' }}
                            </td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    </section>
@endsection
