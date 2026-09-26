<?php

// tests/Feature/Admin/PlatformTrendsTest.php

namespace Tests\Feature\Admin;

use App\Actions\Admin\PlatformTrends;
use App\Models\AiCall;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class PlatformTrendsTest extends TestCase
{
    public function test_it_counts_the_last_eight_weeks_oldest_first(): void
    {
        $now = Carbon::parse('2026-09-24 10:00'); // a Thursday
        Carbon::setTestNow($now);

        $thisWeek = User::factory()->create(['created_at' => $now->copy()->subDay()]);
        User::factory()->create(['created_at' => $now->copy()->subWeeks(2)]);
        User::factory()->create(['created_at' => $now->copy()->subWeeks(12)]); // too old to show

        foreach ([$thisWeek, $thisWeek] as $user) {
            (new AuditLog)->forceFill(['actor_id' => $user->id, 'action' => 'user.login', 'created_at' => $now->copy()->subHours(2)])->save();
        }

        (new AiCall)->forceFill(['feature' => 'scan.class_list', 'model' => 'm', 'status' => 'ok', 'cost_micro_usd' => 1_250_000, 'created_at' => $now])->save();
        (new AiCall)->forceFill(['feature' => 'scan.class_list', 'model' => 'm', 'status' => 'ok', 'cost_micro_usd' => 750_000, 'created_at' => $now])->save();

        $trends = app(PlatformTrends::class)->handle($now);

        $this->assertCount(PlatformTrends::WEEKS, $trends['labels']);
        $this->assertSame('21 Sep', last($trends['labels']));
        $this->assertSame(1, last($trends['new_teachers']));
        $this->assertSame(1, $trends['new_teachers'][PlatformTrends::WEEKS - 3]);
        $this->assertSame(2, array_sum($trends['new_teachers']), 'the 12-week-old teacher is outside the chart');
        $this->assertSame(1, last($trends['active_teachers']), 'two sign-ins by one teacher count once');
        $this->assertSame(2.0, last($trends['ai_cost_usd']));
        $this->assertNull(last($trends['correction_rate']), 'no checked scans: no rate rather than 0%');
    }

    public function test_the_console_shows_the_charts_with_a_table_alternative(): void
    {
        $this->signInAsSuperAdmin();

        $this->get('/admin')
            ->assertOk()
            ->assertSee(__('admin.trends.joining'))
            ->assertSee(__('admin.trends.ai_cost'))
            ->assertSee('data-teos-chart', false)
            ->assertSee(__('today.week.table'));
    }
}
