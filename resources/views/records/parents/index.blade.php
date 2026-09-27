{{-- resources/views/records/parents/index.blade.php --}}
{{-- The parent log: follow-ups coming up, recent contacts (those the teacher may see), and a class's learners to
     pick from to log a new contact. --}}
@extends('layouts.app')

@section('title', __('records.parents.title'))

@section('content')
    <x-page-header :title="__('records.parents.title')" :description="__('records.parents.intro')" />
    <p class="small text-muted">{{ __('records.restricted') }}</p>

    <div class="teos-columns">
        <section class="mb-3">
            @if ($followUps->isNotEmpty())
                <h2 class="h6">{{ __('records.parents.follow_ups') }}</h2>
                <ul class="teos-rows mb-3">
                    @foreach ($followUps as $contact)
                        <li><a href="{{ route('parent-log.learner', $contact->learner_id) }}" class="teos-rows-item"><span class="teos-rows-main"><span class="teos-rows-title">{{ $contact->learner?->full_name }}</span><span class="teos-rows-meta">{{ $contact->reason }}</span></span><span class="small fw-semibold">{{ __('records.parents.follow_up', ['date' => $contact->follow_up_on->translatedFormat('D j M')]) }}</span></a></li>
                    @endforeach
                </ul>
            @endif

            <h2 class="h6">{{ __('records.parents.recent') }}</h2>
            @if ($contacts->isEmpty())
                <p class="text-muted">{{ __('records.parents.none') }}</p>
            @else
                <ul class="teos-rows">
                    @foreach ($contacts as $contact)
                        <li><a href="{{ route('parent-log.learner', $contact->learner_id) }}" class="teos-rows-item"><span class="teos-rows-main"><span class="teos-rows-title">{{ $contact->learner?->full_name }} · {{ __('records.channels.'.$contact->channel) }}</span><span class="teos-rows-meta">{{ $contact->contacted_on->translatedFormat('j M') }} · {{ $contact->reason }}</span></span></a></li>
                    @endforeach
                </ul>
                <div class="mt-3">{{ $contacts->onEachSide(1)->links() }}</div>
            @endif
        </section>

        <section class="mb-3">
            <h2 class="h6">{{ __('records.parents.pick') }}</h2>
            @if ($classes->isEmpty())
                <p class="text-muted">{{ __('records.no_classes_help') }}</p>
            @else
                @include('records.partials.class-picker', ['action' => route('parent-log.index')])
                <ul class="teos-rows">
                    @foreach ($learners as $learner)
                        <li><a href="{{ route('parent-log.learner', $learner) }}" class="teos-rows-item"><span class="teos-rows-main"><span class="teos-rows-title">{{ $learner->full_name }}</span><span class="teos-rows-meta">{{ $learner->guardian_name ?? $learner->admission_number }}</span></span><x-icon name="plus" :size="18" /></a></li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>
@endsection
