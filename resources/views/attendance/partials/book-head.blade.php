{{-- resources/views/attendance/partials/book-head.blade.php --}}
{{-- The top of the register, like the paper book, filled in from what TEOS knows (nothing typed):
     school, title, teacher and TSC number (blank when not set), learning area, term, year, grade, pupils. --}}
@php
    $fields = [
        [__('attendance.book.teacher'), $keeper?->name],
        [__('attendance.book.reg_no'), $keeper?->tsc_number],
        [__('attendance.book.learning_area'), $register->areaName()],
        [__('attendance.book.term'), $grid['term']?->number],
        [__('attendance.book.year'), $register->class->year],
        [__('attendance.book.grade'), $register->class->name],
        [__('attendance.book.total_pupils'), $grid['learners']->count()],
    ];
@endphp
<header class="teos-book-head">
    <p class="teos-book-school"><span>{{ __('attendance.book.school') }}:</span> {{ $school?->name }}</p>
    <p class="teos-book-title">{{ __('attendance.book.title') }}</p>
    <dl class="teos-book-fields">
        @foreach ($fields as [$label, $value])
            <div>
                <dt>{{ $label }}:</dt>
                <dd>{{ $value }}</dd>
            </div>
        @endforeach
    </dl>
</header>
