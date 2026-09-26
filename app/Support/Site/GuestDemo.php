<?php

// app/Support/Site/GuestDemo.php

namespace App\Support\Site;

use App\Enums\Level;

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
     * A register with everyone present except a few.
     *
     * @return array{class: string, date: string, learners: list<array{id: int, name: string, admission: string, status: string}>}
     */
    public static function register(): array
    {
        $exceptions = [3 => 'absent', 8 => 'late', 14 => 'absent', 17 => 'excused'];

        return [
            'class' => self::CLASS_NAME,
            'date' => now()->translatedFormat('l j F'),
            'learners' => array_map(fn (int $index) => [
                'id' => $index + 1,
                'name' => self::LEARNERS[$index][0].' '.self::LEARNERS[$index][1],
                'admission' => (string) (2031 + $index),
                'status' => $exceptions[$index] ?? 'present',
            ], array_keys(self::LEARNERS)),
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
