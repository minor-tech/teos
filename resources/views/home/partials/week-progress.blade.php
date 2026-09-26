{{-- resources/views/home/partials/week-progress.blade.php --}}
{{-- This week so far: registers marked each day (flat bars, always drawn) and planner tasks done. On capable
     phones with 3D touches on, a small 3D version of the same bars replaces the flat one once the page is idle. --}}
@php
    $registers = $progress['registers'];
    $tasks = $progress['tasks'];
@endphp
<section class="teos-card teos-week-progress" aria-labelledby="week-progress-title">
    <div class="teos-card-head">
        <div>
            <h2 id="week-progress-title" class="teos-card-title">{{ __('today.progress.title') }}</h2>
            <p class="teos-card-subtitle">{{ __('today.progress.registers', ['done' => $registers['done'], 'due' => $registers['due']]) }}</p>
        </div>
    </div>

    <div class="teos-week-stage" data-teos-week-scene="{{ json_encode(array_map(fn ($day) => $day['share'], $progress['days'])) }}" @unless (\App\Support\Appearance::effectsEnabled()) data-off @endunless>
        <ol class="teos-week-bars" aria-label="{{ __('today.progress.bars_label') }}">
            @foreach ($progress['days'] as $day)
                <li @class(['is-future' => $day['share'] === null])>
                    <span class="teos-week-bar"><span style="--teos-fill: {{ $day['share'] ?? 0 }}%"></span></span>
                    <span class="teos-week-day">{{ $day['label'] }}</span>
                    <span class="visually-hidden">{{ $day['share'] === null ? __('today.progress.later') : __('today.progress.day', ['marked' => $day['marked']]) }}</span>
                </li>
            @endforeach
        </ol>
    </div>

    @if ($tasks['total'] > 0)
        <div class="teos-week-tasks">
            <span>{{ __('today.progress.tasks', ['done' => $tasks['done'], 'total' => $tasks['total']]) }}</span>
            <span class="progress" role="progressbar" aria-label="{{ __('today.progress.tasks_label') }}" aria-valuenow="{{ $tasks['done'] }}" aria-valuemin="0" aria-valuemax="{{ $tasks['total'] }}">
                <span class="progress-bar" style="width: {{ round($tasks['done'] / $tasks['total'] * 100) }}%"></span>
            </span>
        </div>
    @endif
</section>
