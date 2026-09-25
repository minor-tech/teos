<?php

// app/Support/Attendance/RegisterDays.php

namespace App\Support\Attendance;

use App\Models\SchoolClass;
use App\Models\Term;
use App\Support\SchoolCalendar;
use Illuminate\Support\Carbon;

/**
 * Which days a class can have a register: Monday to Friday, not in the future, in the class's year,
 * and inside the current term's dates (not at half-term). Without any national calendar loaded yet,
 * every past weekday of the class's year is allowed.
 */
final class RegisterDays
{
    public function __construct(private SchoolCalendar $calendar) {}

    /**
     * Why there can't be a register on this day, or null when there can.
     */
    public function problem(SchoolClass $class, Carbon $date, ?Carbon $today = null): ?string
    {
        $today = ($today ?? now())->copy()->startOfDay();
        $date = $date->copy()->startOfDay();

        if ($date->gt($today)) {
            return __('attendance.days.future');
        }

        if ($date->isWeekend()) {
            return __('attendance.days.weekend');
        }

        if ($date->year !== $class->year) {
            return __('attendance.days.other_year', ['year' => $class->year]);
        }

        if (! $this->hasCalendar()) {
            return null;
        }

        $term = $this->calendar->currentTerm($today);

        if ($term === null) {
            return __('attendance.days.holiday');
        }

        if ($date->lt($term->starts_on) || $date->gt($term->ends_on)) {
            return __('attendance.days.outside_term');
        }

        if ($term->isHalfTerm($date)) {
            return __('attendance.days.half_term');
        }

        return null;
    }

    /**
     * The days of a period that can have a register (for summaries and the printed register), up to today.
     *
     * @return list<Carbon>
     */
    public function between(SchoolClass $class, Carbon $from, Carbon $to, ?Carbon $today = null): array
    {
        $days = [];

        for ($day = $from->copy()->startOfDay(); $day->lte($to); $day->addDay()) {
            if ($this->problem($class, $day, $today) === null) {
                $days[] = $day->copy();
            }
        }

        return $days;
    }

    /**
     * The current term's dates, or null (no calendar, or on holiday).
     *
     * @return array{0: Carbon, 1: Carbon}|null
     */
    public function currentTerm(?Carbon $today = null): ?array
    {
        $term = $this->calendar->currentTerm($today);

        return $term ? [$term->starts_on->copy(), $term->ends_on->copy()] : null;
    }

    public function hasCalendar(): bool
    {
        return once(fn () => Term::query()->exists());
    }
}
