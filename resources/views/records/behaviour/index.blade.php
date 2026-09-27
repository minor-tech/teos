{{-- resources/views/records/behaviour/index.blade.php --}}
{{-- The behaviour sheet for a class: every learner with their positive notes and concerns this year (those the
     teacher may see); tap a learner to add a note. --}}
@extends('layouts.app')

@section('title', __('records.behaviour.title'))

@section('content')
    <x-page-header :title="__('records.behaviour.title')" :description="__('records.behaviour.intro')" />
    <p class="small text-muted">{{ __('records.restricted') }}</p>

    @if ($classes->isEmpty())
        <x-empty-state icon="classes" :title="__('records.no_classes')" :text="__('records.no_classes_help')" />
    @else
        @include('records.partials.class-picker', ['action' => route('behaviour.index')])
        <ul class="teos-rows">
            @foreach ($learners as $learner)
                @php $count = $counts[$learner->id] ?? []; @endphp
                <li>
                    <a href="{{ route('behaviour.learner', $learner) }}" class="teos-rows-item">
                        <span class="teos-rows-main">
                            <span class="teos-rows-title">{{ $learner->full_name }}</span>
                            <span class="teos-rows-meta">{{ __('records.behaviour.counts', ['positive' => $count['positive'] ?? 0, 'concern' => $count['concern'] ?? 0]) }}</span>
                        </span>
                        <x-icon name="plus" :size="18" />
                    </a>
                </li>
            @endforeach
        </ul>
    @endif
@endsection
