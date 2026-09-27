{{-- resources/views/records/cocurricular/index.blade.php --}}
{{-- The school's clubs, sports, societies and events with members and achievements; add one. --}}
@extends('layouts.app')

@section('title', __('records.cocurricular.title'))

@section('content')
    <x-page-header :title="__('records.cocurricular.title')" :description="__('records.cocurricular.intro')" />

    <div class="teos-columns">
        <section class="mb-3">
            @if ($activities->isEmpty())
                <x-empty-state icon="target" :title="__('records.cocurricular.none')" :text="__('records.cocurricular.none_help')" />
            @else
                <ul class="teos-rows">
                    @foreach ($activities as $activity)
                        <li><a href="{{ route('cocurricular.show', $activity) }}" class="teos-rows-item"><span class="teos-rows-main"><span class="teos-rows-title">{{ $activity->name }}</span><span class="teos-rows-meta">{{ __('records.activity_kinds.'.$activity->kind) }} · {{ __('records.cocurricular.counts', ['members' => $activity->members_count, 'achievements' => $activity->achievements_count]) }}</span></span></a></li>
                    @endforeach
                </ul>
                <div class="mt-3">{{ $activities->onEachSide(1)->links() }}</div>
            @endif
        </section>

        <section class="teos-card mb-3" aria-labelledby="add-title">
            <h2 id="add-title" class="teos-card-title mb-2">{{ __('records.cocurricular.add') }}</h2>
            <x-safe-form :action="route('cocurricular.store')">
                <x-input name="name" :label="__('records.cocurricular.name')" maxlength="120" autocomplete="off" required />
                <x-select name="kind" :label="__('records.cocurricular.kind')" :options="__('records.activity_kinds')" required />
                <div class="d-grid"><x-button>{{ __('records.cocurricular.save') }}</x-button></div>
            </x-safe-form>
        </section>
    </div>
@endsection
