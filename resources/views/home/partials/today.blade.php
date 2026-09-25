{{-- resources/views/home/partials/today.blade.php --}}
{{-- The teacher's day at a glance: the lesson on now and the next one, then only what needs doing. --}}
@if ($today && $today['school_day'] && ($today['current'] || $today['next']))
    <div class="card mb-3" data-teos-today-lessons>
        <div class="card-body">
            @foreach (['current' => __('timetable.now'), 'next' => __('timetable.next')] as $key => $label)
                @if ($today[$key])
                    <p @class(['mb-0' => $key === 'next' || ! $today['next'], 'mb-2' => $key === 'current' && $today['next']])>
                        <span class="badge {{ $key === 'current' ? 'text-bg-accent' : 'text-bg-secondary' }} me-1">{{ $label }}</span>
                        <span class="fw-semibold">{{ $today[$key]['slot']->label() }}</span>
                        <span class="d-block small text-muted">
                            {{ __('timetable.lesson', ['number' => $today[$key]['lesson']]) }} · {{ $today[$key]['starts'] }}–{{ $today[$key]['ends'] }}
                        </span>
                    </p>
                @endif
            @endforeach
            <a href="{{ route('timetable.today') }}" class="small">{{ __('today.see_day') }}</a>
        </div>
    </div>
@endif

@if ($pending !== [])
    <h2 class="h6">{{ __('today.to_do') }}</h2>
    @foreach ($pending as $item)
        <a href="{{ $item['url'] }}" class="teos-list-row" data-teos-today-item="{{ $item['key'] }}">
            <span class="fw-semibold">{{ $item['text'] }}</span>
        </a>
    @endforeach
@elseif (! $setupSteps)
    <p class="text-muted" data-teos-today-clear>{{ __('today.all_clear') }}</p>
@endif
