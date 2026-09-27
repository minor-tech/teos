{{-- resources/views/home/partials/lesson-card.blade.php --}}
{{-- The lesson on now (or the next one), with the one after it underneath, on school days with lessons; on a day
     without lessons, a short line saying why (the weekend, a holiday). --}}
@if ($today && $today['school_day'] && ($today['current'] || $today['next']))
    @php
        $main = $today['current'] ?? $today['next'];
        $then = $today['current'] ? $today['next'] : null;
    @endphp
    <section class="teos-lesson-card" data-teos-today-lessons aria-label="{{ __('timetable.title') }}">
        <p class="teos-lesson-card-label">
            <x-icon name="clock" :size="16" />
            {{ $today['current'] ? __('timetable.now') : __('timetable.next') }}
        </p>
        <p class="teos-lesson-card-title">{{ $main['slot']->label() }}</p>
        <p class="teos-lesson-card-meta">{{ __('timetable.lesson', ['number' => $main['lesson']]) }} · {{ $main['starts'] }}–{{ $main['ends'] }}</p>

        <div class="teos-lesson-card-next">
            @if ($then)
                <span><span class="teos-lesson-card-then">{{ __('timetable.next') }}</span> {{ $then['slot']->label() }} · {{ $then['starts'] }}</span>
            @else
                <span>{{ __('today.lesson.none') }}</span>
            @endif
            <a href="{{ route('timetable.today') }}" class="teos-lesson-card-link">{{ __('today.see_day') }}<x-icon name="arrow-right" :size="16" /></a>
        </div>
    </section>
@elseif ($today && ! $today['school_day'])
    {{-- No lessons today: say why, so a quiet screen doesn't look broken. --}}
    <p class="teos-lesson-card-off" data-teos-no-lessons>
        <x-icon name="calendar" :size="18" />
        <span>{{ now()->isWeekend() ? __('today.lesson.weekend') : __('today.lesson.off_day') }}</span>
    </p>
@endif
