{{-- resources/views/reports/index.blade.php --}}
{{-- Termly reports for this teacher: their learning-area comments per class ("12 of 40 approved"), and the classes whose
     whole reports they prepare (the class teacher's view, in Forms). --}}
@extends('layouts.app')

@section('title', __('forms.report.title'))

@section('content')
    <x-page-header :title="__('forms.report.title')" :description="__('forms.report.intro')" />

    @if ($terms->isNotEmpty())
        <form method="GET" action="{{ route('reports.index') }}" class="teos-filters teos-filters-2">
            <x-select name="term" :label="__('forms.fields.term')" :options="$terms->mapWithKeys(fn ($option) => [$option->id => __('forms.term_name', ['number' => $option->number, 'year' => now()->year])])->all()" :selected="$term?->id" data-teos-submit-on-change />
            <noscript><x-button variant="outline-primary">{{ __('learners.move.load') }}</x-button></noscript>
        </form>
    @endif

    <div class="teos-columns">
        <section class="mb-3" aria-labelledby="comments-title">
            <h2 id="comments-title" class="h6">{{ __('forms.report.your_comments') }}</h2>
            @if ($pairs->isEmpty())
                <p class="small text-muted">{{ __('forms.report.your_comments_none') }}</p>
            @else
                <ul class="teos-rows">
                    @foreach ($pairs as $pair)
                        @php $done = $progress[$pair->id] ?? ['approved' => 0, 'total' => 0]; @endphp
                        <li>
                            <a href="{{ route('reports.comments', array_filter(['class' => $pair->school_class_id, 'area' => $pair->learning_area_id, 'term' => $term?->id])) }}" class="teos-rows-item">
                                <span class="teos-rows-main">
                                    <span class="teos-rows-title">{{ $pair->learningArea->name }}</span>
                                    <span class="teos-rows-meta">{{ $pair->schoolClass->name }}</span>
                                </span>
                                <span @class(['teos-status', 'teos-status-uploaded' => $done['total'] > 0 && $done['approved'] >= $done['total'], 'teos-status-scoring' => $done['approved'] < $done['total']])>{{ __('forms.report.comments_progress', $done) }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        @if ($classes->isNotEmpty())
            <section class="mb-3" aria-labelledby="classes-title">
                <h2 id="classes-title" class="h6">{{ __('forms.report.your_classes') }}</h2>
                <ul class="teos-rows">
                    @foreach ($classes as $class)
                        <li>
                            <a href="{{ route('forms.show', array_filter(['form' => \App\Support\Forms\FormCatalog::TERMLY_REPORT, 'class' => $class->id, 'term' => $term?->id])) }}" class="teos-rows-item">
                                <span class="teos-rows-main"><span class="teos-rows-title">{{ $class->name }}</span></span>
                                <span class="small">{{ __('forms.report.open_class') }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif
    </div>
@endsection
