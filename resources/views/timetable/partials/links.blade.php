{{-- resources/views/timetable/partials/links.blade.php --}}
{{-- Today · Week · Set timetable, as tabs. $active: today | week | edit --}}
<nav class="teos-tabs" aria-label="{{ __('timetable.title') }}">
    @foreach (['today' => route('timetable.today'), 'week' => route('timetable.week'), 'edit' => route('timetable.edit')] as $key => $href)
        <a href="{{ $href }}" @if ($active === $key) aria-current="page" @endif>{{ __('timetable.tabs.'.$key) }}</a>
    @endforeach
</nav>
