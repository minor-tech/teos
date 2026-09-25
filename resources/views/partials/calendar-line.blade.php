{{-- resources/views/partials/calendar-line.blade.php --}}
{{-- "Term 2, week 5" or "School holidays: Term 3 starts on 5 Jan". Nothing when there is no calendar yet. --}}
@php($calendar = app(\App\Support\SchoolCalendar::class)->status())

@if ($calendar)
    <p class="teos-calendar-line">
        @switch($calendar['kind'])
            @case('term')
                {{ __('calendar.now_term', ['number' => $calendar['term']->number, 'week' => $calendar['week']]) }}
                @break
            @case('half_term')
                {{ __('calendar.now_half_term', ['number' => $calendar['term']->number]) }}
                @break
            @default
                {{ __('calendar.now_holiday', ['number' => $calendar['term']->number, 'date' => $calendar['term']->starts_on->format('j M')]) }}
        @endswitch
    </p>
@endif
