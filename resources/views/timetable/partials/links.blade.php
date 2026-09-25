{{-- resources/views/timetable/partials/links.blade.php --}}
{{-- Today · Week · Set timetable, as tabs. $active: today | week | edit --}}
<nav class="btn-group w-100 mb-3" aria-label="{{ __('timetable.title') }}">
    @foreach (['today' => route('timetable.today'), 'week' => route('timetable.week'), 'edit' => route('timetable.edit')] as $key => $href)
        <a href="{{ $href }}" @class(['btn', 'btn-primary' => $active === $key, 'btn-outline-primary' => $active !== $key]) @if ($active === $key) aria-current="page" @endif>{{ __('timetable.tabs.'.$key) }}</a>
    @endforeach
</nav>
