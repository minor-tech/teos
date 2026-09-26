<?php

// app/Support/Attendance/RegisterGrid.php

namespace App\Support\Attendance;

use App\Enums\AttendanceStatus;
use App\Models\AttendanceMark;
use App\Models\AttendanceRegister;
use App\Models\Learner;
use App\Models\Term;
use App\Support\SchoolCalendar;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * The register as it looks on paper, four weeks at a time: WEEK 1 to WEEK 4, each Monday to Friday and a
 * TOTAL (days present), one row per learner in admission-number order, and a row of the number present each day.
 *
 * Week 1 is the week the term starts in (with no calendar loaded, the week of 1 January). A day is:
 * - "out": outside the term's dates or in the half-term break (greyed);
 * - "future": after today (blank);
 * - "open": a school day up to today; it shows marks only once it has been saved, and "editable" says whether
 *   it can be marked or corrected now (not on holiday, when last term's days can only be read).
 * Two queries for the marks, whatever the block.
 */
final class RegisterGrid
{
    public const WEEKS = 4;

    public function __construct(private SchoolCalendar $calendar, private RegisterDays $registerDays) {}

    /**
     * @param  int|null  $block  1 = weeks 1-4, 2 = weeks 5-8... (null: the block with today in it)
     * @return array{
     *     term: Term|null,
     *     block: int, blocks: int, current_block: int,
     *     weeks: list<array{number: int, days: list<array{date: Carbon, state: 'out'|'future'|'open', today: bool, marked: bool, editable: bool}>}>,
     *     learners: Collection<int, Learner>,
     *     marks: array<string, array<int, AttendanceStatus>>,
     *     week_totals: array<int, array<int, int|null>>,
     *     day_totals: array<string, int>,
     *     today_marked: bool,
     * }
     */
    public function build(Register $register, ?int $block = null, ?Carbon $today = null): array
    {
        $today = ($today ?? now())->copy()->startOfDay();
        $term = $this->term($today, $register->class->year);
        $first = ($term?->starts_on ?? Carbon::create($register->class->year, 1, 1))->copy()->startOfWeek(Carbon::MONDAY)->startOfDay();
        $last = ($term?->ends_on ?? Carbon::create($register->class->year, 12, 31))->copy()->startOfDay();
        $weeksInTerm = intdiv((int) $first->diffInDays($last), 7) + 1;
        $blocks = max(1, (int) ceil($weeksInTerm / self::WEEKS));

        $current = intdiv((int) max(0, $first->diffInDays($today, false)), 7) + 1;
        $currentBlock = max(1, min($blocks, (int) ceil(min($current, $weeksInTerm) / self::WEEKS)));
        $block = max(1, min($blocks, $block ?? $currentBlock));

        $from = $first->copy()->addWeeks(($block - 1) * self::WEEKS);
        $to = $from->copy()->addWeeks(self::WEEKS)->subDays(3); // the Friday of the fourth week

        // Marked days of this register in the block, and their marks.
        $book = $register->book();
        $days = $book ? AttendanceRegister::acrossSchools()
            ->where('attendance_book_id', $book->id)
            ->where('date', '>=', $from->toDateString())
            ->where('date', '<=', $to->copy()->endOfDay()->toDateTimeString())
            ->get(['id', 'date']) : collect();
        $dates = $days->mapWithKeys(fn (AttendanceRegister $day) => [$day->id => $day->date->toDateString()]);

        $marks = [];
        AttendanceMark::query()
            ->whereIn('attendance_register_id', $days->pluck('id')->all())
            ->get(['attendance_register_id', 'learner_id', 'status'])
            ->each(function (AttendanceMark $mark) use (&$marks, $dates): void {
                $marks[$dates[$mark->attendance_register_id]][$mark->learner_id] = $mark->status;
            });

        $learners = ClassRoll::inRegisterOrder($register->class);
        $weeks = [];
        $weekTotals = [];
        $dayTotals = [];

        for ($index = 0; $index < self::WEEKS; $index++) {
            $monday = $from->copy()->addWeeks($index);
            $number = ($block - 1) * self::WEEKS + $index + 1;
            $week = ['number' => $number, 'days' => []];
            $markedInWeek = false;

            for ($offset = 0; $offset < 5; $offset++) {
                $date = $monday->copy()->addDays($offset);
                $key = $date->toDateString();
                $marked = isset($marks[$key]);
                $markedInWeek = $markedInWeek || $marked;

                $state = $this->state($date, $term, $today, $register->class->year);
                $week['days'][] = [
                    'date' => $date,
                    'state' => $state,
                    'today' => $date->isSameDay($today),
                    'marked' => $marked,
                    // Can be marked or corrected now (on holiday, last term's days can only be read).
                    'editable' => $state === 'open' && $this->registerDays->problem($register->class, $date, $today) === null,
                ];

                if ($marked) {
                    $dayTotals[$key] = count(array_filter($marks[$key], fn (AttendanceStatus $status) => $status->attended()));
                }
            }

            foreach ($learners as $learner) {
                if (! $markedInWeek) {
                    $weekTotals[$learner->id][$number] = null;

                    continue;
                }

                $present = 0;
                foreach ($week['days'] as $day) {
                    $status = $marks[$day['date']->toDateString()][$learner->id] ?? null;
                    $present += $status?->attended() ? 1 : 0;
                }
                $weekTotals[$learner->id][$number] = $present;
            }

            $weeks[] = $week;
        }

        return [
            'term' => $term,
            'block' => $block,
            'blocks' => $blocks,
            'current_block' => $currentBlock,
            'weeks' => $weeks,
            'learners' => $learners,
            'marks' => $marks,
            'week_totals' => $weekTotals,
            'day_totals' => $dayTotals,
            'today_marked' => isset($marks[$today->toDateString()]),
        ];
    }

    /**
     * The term the register shows: the one today is in, or on holiday the last one that has started this year.
     */
    public function term(Carbon $today, int $year): ?Term
    {
        return $this->calendar->currentTerm($today) ?? Term::query()
            ->whereHas('academicYear', fn ($query) => $query->where('year', $year))
            ->whereDate('starts_on', '<=', $today->toDateString())
            ->orderByDesc('starts_on')
            ->first();
    }

    /**
     * @return 'out'|'future'|'open'
     */
    private function state(Carbon $date, ?Term $term, Carbon $today, int $year): string
    {
        if ($date->year !== $year || ($term && ($date->lt($term->starts_on) || $date->gt($term->ends_on) || $term->isHalfTerm($date)))) {
            return 'out';
        }

        return $date->gt($today) ? 'future' : 'open';
    }
}
