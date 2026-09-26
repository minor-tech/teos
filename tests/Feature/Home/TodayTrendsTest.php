<?php

// tests/Feature/Home/TodayTrendsTest.php

namespace Tests\Feature\Home;

use App\Actions\Today\RecordDailyStats;
use App\Enums\TaskRepeat;
use App\Models\DailyStat;
use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class TodayTrendsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2026-09-28 09:00'));
    }

    private function tasksDue(User $teacher, int $count): void
    {
        foreach (range(1, $count) as $number) {
            (new Task)->forceFill([
                'school_id' => $teacher->school_id, 'user_id' => $teacher->id, 'title' => 'Task '.$number,
                'due_on' => now()->toDateString(), 'repeat' => TaskRepeat::None->value,
            ])->save();
        }
    }

    /**
     * @param  array{scans?: int, sba?: int, tasks?: int}  $values
     */
    private function earlierDay(User $teacher, string $date, array $values): void
    {
        (new DailyStat)->forceFill(['school_id' => $teacher->school_id, 'user_id' => $teacher->id, 'date' => $date, ...$values])->save();
    }

    public function test_opening_today_keeps_one_row_a_day_with_the_latest_numbers(): void
    {
        $teacher = $this->signInAsTeacher();
        $this->tasksDue($teacher, 2);

        $this->get('/')->assertOk();
        $this->get('/')->assertOk();
        $this->assertSame(1, DailyStat::acrossSchools()->where('user_id', $teacher->id)->count());
        $this->assertSame(2, DailyStat::acrossSchools()->sole()->tasks);

        $this->tasksDue($teacher, 1);
        $this->get('/')->assertOk();
        $this->assertSame(3, DailyStat::acrossSchools()->sole()->tasks, 'Later the same day, the row is updated, not duplicated.');
    }

    public function test_with_no_earlier_day_there_is_no_sparkline_and_no_trend(): void
    {
        $teacher = $this->signInAsTeacher();
        $this->tasksDue($teacher, 2);

        $this->get('/')->assertOk()->assertDontSee('teos-sparkline', false)->assertDontSee('teos-trend', false);
    }

    public function test_fewer_tasks_than_yesterday_is_green_and_more_is_red(): void
    {
        $teacher = $this->signInAsTeacher();
        $this->earlierDay($teacher, '2026-09-27', ['tasks' => 4]);
        $this->tasksDue($teacher, 2);

        $this->get('/')->assertOk()
            ->assertSee('teos-sparkline', false)
            ->assertSee('teos-trend is-good', false)
            ->assertSee(__('today.trend.since_yesterday'));

        $this->tasksDue($teacher, 5);
        $this->get('/')->assertSee('teos-trend is-bad', false);
    }

    public function test_the_trend_compares_with_the_last_day_saved_and_says_which(): void
    {
        $teacher = $this->signInAsTeacher();
        $this->earlierDay($teacher, '2026-09-24', ['tasks' => 1]);
        $this->tasksDue($teacher, 1);

        $history = app(RecordDailyStats::class)->handle($teacher, ['scans' => 0, 'sba' => 0, 'tasks' => 1]);
        $this->assertSame(0, $history['tasks']['change']);
        $this->assertSame('2026-09-24', $history['tasks']['since']->toDateString());
        $this->assertSame([1, 1], $history['tasks']['points']);

        $this->get('/')->assertSee(__('today.trend.since_day', ['day' => 'Thu']))->assertSee(__('today.trend.no_change'));
    }

    public function test_another_teachers_days_are_never_used(): void
    {
        $teacher = $this->signInAsTeacher();
        $colleague = User::factory()->create(['school_id' => $teacher->school_id]);
        $this->earlierDay($colleague, '2026-09-27', ['tasks' => 9]);
        $this->tasksDue($teacher, 1);

        $this->get('/')->assertOk()->assertDontSee('teos-trend', false);
    }
}
