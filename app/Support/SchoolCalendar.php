<?php

// app/Support/SchoolCalendar.php

namespace App\Support;

use App\Models\AcademicYear;
use App\Models\Term;
use Illuminate\Support\Carbon;

/**
 * Where we are in the national school calendar, worked out from the dates (no "current" flags).
 * Results are kept for the rest of the request.
 */
class SchoolCalendar
{
    /** @var array<string, mixed> */
    private array $cache = [];

    public function currentTerm(?Carbon $today = null): ?Term
    {
        $day = $this->day($today);

        return $this->remember('current:'.$day, fn () => Term::query()
            ->with('academicYear')
            ->whereDate('starts_on', '<=', $day)
            ->whereDate('ends_on', '>=', $day)
            ->first());
    }

    public function nextTerm(?Carbon $today = null): ?Term
    {
        $day = $this->day($today);

        return $this->remember('next:'.$day, fn () => Term::query()
            ->with('academicYear')
            ->whereDate('starts_on', '>', $day)
            ->orderBy('starts_on')
            ->first());
    }

    /**
     * The year containing today, or else the latest year that has started.
     */
    public function currentYear(?Carbon $today = null): ?AcademicYear
    {
        $year = ($today ?? now())->year;

        return $this->remember('year:'.$year, fn () => AcademicYear::query()
            ->where('year', '<=', $year)
            ->orderByDesc('year')
            ->first());
    }

    /**
     * For the line on home: in a term (with week number and half-term), on holiday (with the
     * next term), or null when there is no calendar yet.
     *
     * @return array{kind: 'term'|'half_term'|'holiday', term: Term, week?: int}|null
     */
    public function status(?Carbon $today = null): ?array
    {
        $day = ($today ?? now())->copy()->startOfDay();

        if (($term = $this->currentTerm($day)) !== null) {
            return [
                'kind' => $term->isHalfTerm($day) ? 'half_term' : 'term',
                'term' => $term,
                'week' => intdiv((int) $term->starts_on->diffInDays($day), 7) + 1,
            ];
        }

        if (($next = $this->nextTerm($day)) !== null) {
            return ['kind' => 'holiday', 'term' => $next];
        }

        return null;
    }

    /**
     * A day learners are in school as far as the national calendar knows: inside a term and not in
     * half-term. Without any calendar yet, every day counts (TEOS can't know better).
     * Weekends and the school's own days are checked separately (App\Support\Timetable\SchoolDay).
     */
    public function isTermDay(?Carbon $day = null): bool
    {
        $day = ($day ?? now())->copy()->startOfDay();

        if (! $this->remember('has-terms', fn () => Term::query()->exists())) {
            return true;
        }

        $term = $this->currentTerm($day);

        return $term !== null && ! $term->isHalfTerm($day);
    }

    private function day(?Carbon $today): string
    {
        return ($today ?? now())->toDateString();
    }

    /**
     * @template T
     *
     * @param  callable(): T  $callback
     * @return T
     */
    private function remember(string $key, callable $callback): mixed
    {
        if (! array_key_exists($key, $this->cache)) {
            $this->cache[$key] = $callback();
        }

        return $this->cache[$key];
    }
}
