{{-- resources/views/records/cocurricular/show.blade.php --}}
{{-- One activity: members with their roles (add from a class by ticking), and achievements with their level. --}}
@extends('layouts.app')

@section('title', $activity->name)

@section('content')
    <x-page-header :title="$activity->name" :back="route('cocurricular.index')" :back-label="__('records.cocurricular.title')" :description="__('records.activity_kinds.'.$activity->kind)" />

    <div class="teos-columns">
        <section class="mb-3" aria-labelledby="members-title">
            <h2 id="members-title" class="h6">{{ __('records.cocurricular.members') }} ({{ $members->count() }})</h2>
            @if ($members->isEmpty())
                <p class="text-muted">{{ __('records.cocurricular.no_members') }}</p>
            @else
                <ul class="teos-rows mb-3">
                    @foreach ($members as $member)
                        <li>
                            <div class="teos-rows-item">
                                <span class="teos-rows-main"><span class="teos-rows-title">{{ $member->learner?->full_name }}</span><span class="teos-rows-meta">{{ __('records.roles.'.$member->role) }}</span></span>
                                <x-safe-form :action="route('cocurricular.members.destroy', $member)" method="DELETE"><button type="submit" class="btn btn-link btn-sm p-0">{{ __('records.cocurricular.remove') }}</button></x-safe-form>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif

            <h2 class="h6">{{ __('records.cocurricular.achievements') }}</h2>
            @if ($achievements->isEmpty())
                <p class="text-muted">{{ __('records.cocurricular.no_achievements') }}</p>
            @else
                <ul class="teos-rows mb-3">
                    @foreach ($achievements as $achievement)
                        <li><div class="teos-rows-item"><span class="teos-rows-main"><span class="teos-rows-title">{{ $achievement->title }}</span><span class="teos-rows-meta">{{ $achievement->learner?->full_name ?? __('records.cocurricular.team') }} · {{ __('records.levels.'.$achievement->level) }} · {{ $achievement->achieved_on->translatedFormat('j M Y') }}</span></span></div></li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section>
            @if ($classes->isNotEmpty())
                <div class="teos-card mb-3">
                    <h2 class="teos-card-title mb-2">{{ __('records.cocurricular.add_members') }}</h2>
                    @include('records.partials.class-picker', ['action' => route('cocurricular.show', $activity)])
                    <x-safe-form :action="route('cocurricular.members', $activity)">
                        <input type="hidden" name="class_id" value="{{ $class?->id }}">
                        <x-select name="role" :label="__('records.cocurricular.role')" :options="__('records.roles')" selected="member" required />
                        <x-field-error for="learner_ids" class="d-block mb-2" />
                        <div class="teos-check-list mb-3">
                            @foreach ($classLearners as $learner)
                                @continue($members->contains('learner_id', $learner->id))
                                <label class="teos-check-row"><input class="form-check-input" type="checkbox" name="learner_ids[]" value="{{ $learner->id }}"><span>{{ $learner->full_name }}</span></label>
                            @endforeach
                        </div>
                        <div class="d-grid"><x-button variant="outline-primary">{{ __('records.cocurricular.add_members') }}</x-button></div>
                    </x-safe-form>
                </div>
            @endif

            <div class="teos-card">
                <h2 class="teos-card-title mb-2">{{ __('records.cocurricular.add_achievement') }}</h2>
                <x-safe-form :action="route('cocurricular.achievements', $activity)" :reset-on-success="true">
                    <x-select name="learner_id" :label="__('records.cocurricular.who')" :options="$members->mapWithKeys(fn ($member) => [$member->learner_id => $member->learner?->full_name])->all()" :placeholder="__('records.cocurricular.team')" />
                    <x-input name="title" :label="__('records.cocurricular.what')" maxlength="150" autocomplete="off" required />
                    <div class="row g-2">
                        <div class="col-6"><x-select name="level" :label="__('records.cocurricular.level')" :options="__('records.levels')" required /></div>
                        <div class="col-6"><x-input name="achieved_on" type="date" :label="__('records.cocurricular.achieved_on')" :value="now()->toDateString()" :max="now()->toDateString()" required /></div>
                    </div>
                    <div class="d-grid"><x-button variant="outline-primary">{{ __('records.cocurricular.add_achievement') }}</x-button></div>
                </x-safe-form>
            </div>
        </section>
    </div>
@endsection
