{{-- resources/views/site/demo/rubric.blade.php --}}
{{-- Demo rubric grid. Phones: one sub-strand at a time, tap a level per learner (as in the real app).
     Tablets and desktops: the whole class at a glance too, learners down and sub-strands across. --}}
@extends('layouts.demo')

@section('title', __('site.demo.rubric'))

@section('content')
    @php
        $levels = \App\Enums\Level::cases();
        $sub = max(0, min(count($rubric['subStrands']) - 1, (int) request('sub', 0)));
        $subStrand = $rubric['subStrands'][$sub];
    @endphp

    <x-page-header :title="$rubric['assessment']" :subtitle="$rubric['area'].' · '.__('site.demo.rubric_intro')" />

    <nav class="teos-day-tabs" aria-label="{{ __('assessments.sub_strands') }}">
        @foreach ($rubric['subStrands'] as $index => $option)
            <a href="{{ route('demo.rubric', ['sub' => $index]) }}" @class(['btn btn-sm', 'btn-primary' => $index === $sub, 'btn-outline-secondary' => $index !== $sub]) @if ($index === $sub) aria-current="page" @endif title="{{ $option['name'] }}">{{ $option['number'] }}</a>
        @endforeach
    </nav>

    <div class="teos-columns">
        <section aria-labelledby="sub-title">
            <h2 id="sub-title" class="teos-card-title mb-3">{{ $subStrand['number'] }} {{ $subStrand['name'] }}</h2>
            <form onsubmit="return false">
                <div class="teos-register-list">
                    @foreach ($rubric['rows'] as $rowIndex => $row)
                        @php
                            $current = $row['levels'][$sub];
                        @endphp
                        <div class="teos-register-row" role="radiogroup" aria-label="{{ $row['name'] }}">
                            <span class="teos-register-name">{{ $row['name'] }}</span>
                            <span class="teos-register-choices">
                                @foreach ($levels as $level)
                                    <input type="radio" class="btn-check" name="demo-level-{{ $rowIndex }}" id="demo-level-{{ $rowIndex }}-{{ $level->value }}" value="{{ $level->value }}" @checked($current === $level->value)>
                                    <label class="btn teos-mark teos-level-{{ strtolower($level->value) }}" for="demo-level-{{ $rowIndex }}-{{ $level->value }}" title="{{ $level->label() }}">{{ $level->value }}</label>
                                @endforeach
                            </span>
                        </div>
                    @endforeach
                </div>
                <div class="teos-sticky-actions">
                    <a href="{{ route('signup') }}" class="btn btn-lg btn-primary w-100" data-teos-sheet-open="teos-demo-signup">{{ __('site.demo.save_levels') }}</a>
                </div>
            </form>
        </section>

        <section class="d-none d-md-block" aria-labelledby="grid-title">
            <h2 id="grid-title" class="teos-card-title mb-3">{{ __('assessments.sub_strands') }}</h2>
            <div class="teos-grid-scroll" tabindex="0" role="region" aria-labelledby="grid-title">
                <table class="table teos-level-grid">
                    <thead>
                        <tr>
                            <th scope="col">{{ __('learners.col_name') }}</th>
                            @foreach ($rubric['subStrands'] as $option)
                                <th scope="col" title="{{ $option['name'] }}">{{ $option['number'] }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rubric['rows'] as $row)
                            <tr>
                                <th scope="row">{{ $row['name'] }}</th>
                                @foreach ($row['levels'] as $level)
                                    <td>
                                        @if ($level)
                                            <span class="teos-level teos-level-{{ strtolower($level) }}">{{ $level }}</span>
                                        @else
                                            <span class="teos-level teos-level-none" title="{{ __('site.demo.not_set') }}">–<span class="visually-hidden">{{ __('site.demo.not_set') }}</span></span>
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    </div>
@endsection
