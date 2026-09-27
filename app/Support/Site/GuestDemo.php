<?php

// app/Support/Site/GuestDemo.php

namespace App\Support\Site;

use App\Enums\AttendanceStatus;
use App\Enums\Level;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Stream;
use App\Models\Term;
use App\Models\User;
use App\Support\Attendance\Register;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Fixed sample data for "Try the demo" on the public website: a made-up teacher at a made-up school.
 * Never read from or written to the database, and never real learners. Names are common Kenyan names.
 */
final class GuestDemo
{
    public const TEACHER = 'Mwalimu Achieng Odhiambo';

    public const SCHOOL = 'Sample Junior School';

    public const CLASS_NAME = 'Grade 8 East';

    /** @var list<array{0: string, 1: string}> first and last names */
    private const LEARNERS = [
        ['Amani', 'Wanjiru'], ['Baraka', 'Otieno'], ['Chebet', 'Kiprono'], ['Daudi', 'Mwangi'], ['Esther', 'Akinyi'],
        ['Faith', 'Njeri'], ['Hassan', 'Juma'], ['Imani', 'Wambui'], ['Jabari', 'Kiprop'], ['Kendi', 'Muthoni'],
        ['Lulu', 'Achieng'], ['Mercy', 'Chelimo'], ['Nuru', 'Mohamed'], ['Ochieng', 'Omondi'], ['Pendo', 'Nekesa'],
        ['Rehema', 'Atieno'], ['Samuel', 'Kamau'], ['Tumaini', 'Mutua'], ['Wafula', 'Barasa'], ['Zawadi', 'Kerubo'],
    ];

    /**
     * @return array<string, mixed>
     */
    public static function today(): array
    {
        return [
            'teacher' => self::TEACHER,
            'school' => self::SCHOOL,
            // The same shape as App\Support\Today\TodayStats and RecordDailyStats, with fixed sample numbers.
            'stats' => [
                'attendance' => [
                    'present' => 42, 'total' => 45, 'rate' => 93, 'marked' => 1, 'classes' => 1, 'trend' => 2,
                    'days' => array_map(fn (string $label, int $rate, bool $today) => ['label' => $label, 'rate' => $rate, 'today' => $today], ['Mon', 'Tue', 'Wed', 'Thu', 'Fri'], [91, 95, 90, 94, 93], [false, false, false, false, true]),
                ],
                'scans' => 2, 'sba' => 3, 'tasks' => 4,
            ],
            'history' => [
                'scans' => ['points' => [3, 1, 4, 2, 3, 3, 2], 'change' => -1, 'since' => now()->subDay()],
                'sba' => ['points' => [6, 6, 5, 5, 4, 4, 3], 'change' => -1, 'since' => now()->subDay()],
                'tasks' => ['points' => [2, 3, 3, 2, 4, 2, 4], 'change' => 2, 'since' => now()->subDay()],
            ],
            'lesson' => [
                'label' => 'Grade 8 East · Integrated Science',
                'number' => 3,
                'starts' => '09:20',
                'ends' => '10:00',
                'next' => 'Grade 7 West · Mathematics',
                'next_starts' => '10:10',
            ],
            'pending' => [
                ['icon' => 'attendance', 'tone' => 'is-warning', 'button' => 'soft-warning', 'text' => __('today.register_not_marked', ['class' => self::CLASS_NAME]), 'action' => __('today.actions.register'), 'url' => route('demo.attendance')],
                ['icon' => 'scan', 'tone' => 'is-solid', 'button' => 'primary', 'text' => trans_choice('today.scans_waiting', 2, ['count' => 2]), 'action' => __('today.actions.scans'), 'url' => null],
                ['icon' => 'sba', 'tone' => 'is-danger', 'button' => 'soft-danger', 'text' => trans_choice('today.sba_missing', 3, ['count' => 3, 'date' => now()->addDays(9)->translatedFormat('j M')]), 'action' => __('today.actions.sba'), 'url' => route('demo.rubric')],
                ['icon' => 'planner', 'tone' => '', 'button' => 'secondary', 'text' => trans_choice('today.tasks_due', 4, ['count' => 4]), 'action' => __('today.actions.tasks'), 'url' => null],
            ],
        ];
    }

    /**
     * A register like the paper book for the demo's Class register: four weeks (weeks 5-8, today in week 6),
     * past days marked with a few absences, one day never marked, today left for the visitor to mark. Built
     * from unsaved models so the real register partials draw it; nothing is read from or written to the database.
     *
     * @return array{register: Register, keeper: User, school: School, date: Carbon, learners: Collection<int, object{id: int, full_name: string, first_name: string, middle_name: null, last_name: string, admission_number: string}>, grid: array<string, mixed>}
     */
    public static function register(): array
    {
        $today = now()->startOfDay();
        while ($today->isWeekend()) {
            $today->subDay();
        }

        $class = (new SchoolClass)->forceFill(['grade' => 8, 'year' => $today->year]);
        $class->setRelation('stream', (new Stream)->forceFill(['name' => 'East']));

        $learners = collect(array_keys(self::LEARNERS))->map(fn (int $index) => (object) [
            'id' => $index + 1,
            'first_name' => self::LEARNERS[$index][0],
            'middle_name' => null,
            'last_name' => self::LEARNERS[$index][1],
            'full_name' => self::LEARNERS[$index][0].' '.self::LEARNERS[$index][1],
            'admission_number' => (string) (2031 + $index),
        ]);

        // Weeks 5-8: the week before today's, today's (week 6), and two to come.
        $monday = $today->copy()->startOfWeek(Carbon::MONDAY)->subWeek();
        $weeks = [];
        $marks = [];
        $weekTotals = [];
        $dayTotals = [];
        $skipped = $monday->copy()->addDays(2)->toDateString(); // one past day never marked

        foreach (range(0, 3) as $index) {
            $number = 5 + $index;
            $week = ['number' => $number, 'days' => []];

            foreach (range(0, 4) as $offset) {
                $date = $monday->copy()->addWeeks($index)->addDays($offset);
                $key = $date->toDateString();
                $marked = $date->lt($today) && $key !== $skipped;

                if ($marked) {
                    foreach ($learners as $position => $learner) {
                        $roll = ($position * 17 + $offset * 31 + $index * 7) % 100;
                        $marks[$key][$learner->id] = match (true) {
                            $roll < 6 => AttendanceStatus::Absent,
                            $roll < 10 => AttendanceStatus::Late,
                            $roll < 12 => AttendanceStatus::Excused,
                            default => AttendanceStatus::Present,
                        };
                    }
                    $dayTotals[$key] = count(array_filter($marks[$key], fn (AttendanceStatus $status) => $status->attended()));
                }

                $week['days'][] = ['date' => $date, 'state' => $date->gt($today) ? 'future' : 'open', 'today' => $date->isSameDay($today), 'marked' => $marked, 'editable' => false];
            }

            foreach ($learners as $learner) {
                $days = array_filter($week['days'], fn (array $day) => $day['marked']);
                $weekTotals[$learner->id][$number] = $days === [] ? null : count(array_filter($days, fn (array $day) => $marks[$day['date']->toDateString()][$learner->id]->attended()));
            }

            $weeks[] = $week;
        }

        return [
            'register' => new Register($class),
            'keeper' => (new User)->forceFill(['name' => self::TEACHER, 'tsc_number' => '123456']),
            'school' => (new School)->forceFill(['name' => self::SCHOOL]),
            'date' => $today,
            'learners' => $learners,
            'grid' => [
                'term' => (new Term)->forceFill(['number' => 3]),
                'block' => 2, 'blocks' => 4, 'current_block' => 2,
                'weeks' => $weeks,
                'learners' => $learners,
                'marks' => $marks,
                'week_totals' => $weekTotals,
                'day_totals' => $dayTotals,
                'today_marked' => false,
            ],
        ];
    }

    /**
     * An SBA rubric: learners down, sub-strands across, most levels in.
     *
     * @return array{assessment: string, area: string, subStrands: list<array{number: string, name: string}>, rows: list<array{name: string, levels: list<string|null>}>}
     */
    public static function rubric(): array
    {
        $subStrands = [
            ['number' => '1.1', 'name' => 'Mixtures and their separation'],
            ['number' => '1.2', 'name' => 'Acids, bases and indicators'],
            ['number' => '2.1', 'name' => 'The human digestive system'],
            ['number' => '2.2', 'name' => 'Reproduction in plants'],
            ['number' => '3.1', 'name' => 'Electrical energy'],
        ];
        $levels = ['EE', 'ME', 'ME', 'AE', 'ME', 'BE', 'ME', 'EE', 'AE', 'ME', 'ME', 'EE'];

        $rows = [];
        foreach (array_slice(self::LEARNERS, 0, 12) as $index => [$first, $last]) {
            $row = [];
            foreach ($subStrands as $column => $subStrand) {
                // A few gaps, so the grid shows what's still missing
                $row[] = ($index + $column) % 11 === 5 ? null : $levels[($index + $column * 3) % count($levels)];
            }
            $rows[] = ['name' => $first.' '.$last, 'levels' => $row];
        }

        return [
            'assessment' => 'SBA project: Separating mixtures',
            'area' => 'Integrated Science',
            'subStrands' => $subStrands,
            'rows' => $rows,
        ];
    }

    /**
     * One learner's record: levels per strand this term, marks over time, attendance.
     *
     * @return array<string, mixed>
     */
    public static function learner(): array
    {
        return [
            'name' => 'Esther Akinyi',
            'admission' => '2035',
            'class' => self::CLASS_NAME,
            'attendance' => ['present' => 58, 'days' => 62, 'rate' => 94],
            'strands' => [
                ['area' => 'Integrated Science', 'strand' => 'Mixtures, elements and compounds', 'level' => Level::Meeting->value, 'trend' => [2, 3, 3]],
                ['area' => 'Integrated Science', 'strand' => 'Living things and their environment', 'level' => Level::Exceeding->value, 'trend' => [3, 3, 4]],
                ['area' => 'Mathematics', 'strand' => 'Numbers', 'level' => Level::Approaching->value, 'trend' => [3, 2, 2]],
                ['area' => 'Mathematics', 'strand' => 'Geometry', 'level' => Level::Meeting->value, 'trend' => [2, 2, 3]],
                ['area' => 'English', 'strand' => 'Reading', 'level' => Level::Exceeding->value, 'trend' => [4, 4, 4]],
            ],
            'marks' => [
                'labels' => ['CAT 1', 'CAT 2', 'Mid-term', 'CAT 3', 'End term'],
                'learner' => [62, 68, 71, 66, 74],
                'class' => [58, 61, 63, 60, 65],
            ],
        ];
    }
}
