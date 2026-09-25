<?php

// tests/Feature/Calendar/CalendarTest.php

namespace Tests\Feature\Calendar;

use App\Actions\Calendar\SaveAcademicYear;
use App\Enums\Role;
use App\Models\AcademicYear;
use App\Models\AuditLog;
use App\Models\User;
use App\Support\SchoolCalendar;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CalendarTest extends TestCase
{
    /**
     * Made-up test dates (not the real Ministry calendar).
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function input(array $overrides = []): array
    {
        return array_replace_recursive([
            'year' => 2031,
            'terms' => [
                1 => ['starts_on' => '2031-01-06', 'ends_on' => '2031-04-04', 'half_term_starts_on' => '2031-02-20', 'half_term_ends_on' => '2031-02-24'],
                2 => ['starts_on' => '2031-04-28', 'ends_on' => '2031-08-01', 'half_term_starts_on' => null, 'half_term_ends_on' => null],
                3 => ['starts_on' => '2031-08-25', 'ends_on' => '2031-10-31', 'half_term_starts_on' => null, 'half_term_ends_on' => null],
            ],
        ], $overrides);
    }

    private function saveYear(array $overrides = []): AcademicYear
    {
        return app(SaveAcademicYear::class)->handle($this->userWithRole(Role::SuperAdmin), $this->input($overrides));
    }

    // --- Saving ---------------------------------------------------------------------------

    public function test_the_super_admin_adds_a_year_with_three_terms(): void
    {
        $admin = $this->signInAsSuperAdmin();

        $this->get('/admin/calendar')->assertOk()->assertSee(__('calendar.empty'));
        $this->get('/admin/calendar/create')->assertOk()->assertSee('name="terms[1][starts_on]"', false);

        $this->postJson('/admin/calendar', $this->input())->assertOk()->assertJson(['redirect' => route('admin.calendar.index')]);

        $year = AcademicYear::query()->with('terms')->sole();
        $this->assertSame(2031, $year->year);
        $this->assertSame([1, 2, 3], $year->terms->pluck('number')->all());
        $this->assertSame('2031-02-20', $year->terms[0]->half_term_starts_on->toDateString());
        $this->assertNull($year->terms[1]->half_term_starts_on);
        $this->assertSame(1, AuditLog::query()->where('action', 'calendar.created')->where('actor_id', $admin->id)->count());

        $this->get('/admin/calendar')->assertSee('2031')->assertSee(__('calendar.term_line', ['number' => 1, 'from' => '6 Jan', 'to' => '4 Apr']));
    }

    public function test_editing_a_year_updates_its_terms(): void
    {
        $year = $this->saveYear();
        $this->signInAsSuperAdmin();

        $this->putJson(route('admin.calendar.update', $year), $this->input(['terms' => [3 => ['ends_on' => '2031-11-07']]]))->assertOk();

        $this->assertSame('2031-11-07', $year->fresh()->terms[2]->ends_on->toDateString());
        $this->assertSame(3, $year->terms()->count());
    }

    /**
     * @return array<string, array{array<string, mixed>, string, string}>
     */
    public static function badDates(): array
    {
        return [
            'term ends before it starts' => [['terms' => [2 => ['ends_on' => '2031-04-01']]], 'terms.2.ends_on', 'calendar.errors.ends_before_start'],
            'half-term outside the term' => [['terms' => [1 => ['half_term_starts_on' => '2031-01-01', 'half_term_ends_on' => '2031-01-03']]], 'terms.1.half_term_starts_on', 'calendar.errors.half_term_outside'],
            'half-term ends before it starts' => [['terms' => [1 => ['half_term_starts_on' => '2031-02-24', 'half_term_ends_on' => '2031-02-20']]], 'terms.1.half_term_ends_on', 'calendar.errors.half_term_order'],
            'half-term with only one date' => [['terms' => [1 => ['half_term_ends_on' => null]]], 'terms.1.half_term_ends_on', ''],
            'terms overlap' => [['terms' => [2 => ['starts_on' => '2031-04-01']]], 'terms.2.starts_on', 'calendar.errors.overlap'],
            'terms out of order' => [['terms' => [3 => ['starts_on' => '2031-03-01', 'ends_on' => '2031-03-20']]], 'terms.3.starts_on', 'calendar.errors.overlap'],
        ];
    }

    #[DataProvider('badDates')]
    public function test_bad_dates_are_refused(array $overrides, string $field, string $messageKey): void
    {
        $this->signInAsSuperAdmin();

        $response = $this->postJson('/admin/calendar', $this->input($overrides))->assertJsonValidationErrors($field);

        if ($messageKey !== '') {
            // Error keys contain dots (terms.2.ends_on), so read the errors array directly.
            $this->assertStringStartsWith(explode(':', __($messageKey))[0], $response->json('errors')[$field][0]);
        }

        $this->assertSame(0, AcademicYear::query()->count());
    }

    public function test_a_year_can_only_be_added_once(): void
    {
        $this->saveYear();
        $this->signInAsSuperAdmin();

        $this->postJson('/admin/calendar', $this->input())->assertJsonValidationErrors('year');
    }

    public function test_only_the_super_admin_manages_the_calendar(): void
    {
        $this->signInAsSchoolAdmin();

        $this->get('/admin/calendar')->assertForbidden();
        $this->postJson('/admin/calendar', $this->input())->assertForbidden();
        $this->assertSame(0, AcademicYear::query()->count());
    }

    // --- Where we are -------------------------------------------------------------------------

    public function test_the_current_term_and_week_come_from_the_dates(): void
    {
        $this->saveYear();
        $calendar = new SchoolCalendar;

        $status = $calendar->status(Carbon::parse('2031-05-13'));
        $this->assertSame('term', $status['kind']);
        $this->assertSame(2, $status['term']->number);
        $this->assertSame(3, $status['week']);
        $this->assertSame(2031, $calendar->currentYear(Carbon::parse('2031-05-13'))->year);
    }

    public function test_half_term_and_holidays(): void
    {
        $this->saveYear();

        $this->assertSame('half_term', (new SchoolCalendar)->status(Carbon::parse('2031-02-21'))['kind']);

        $holiday = (new SchoolCalendar)->status(Carbon::parse('2031-04-10'));
        $this->assertSame('holiday', $holiday['kind']);
        $this->assertSame(2, $holiday['term']->number);
    }

    public function test_after_the_last_term_the_latest_year_is_still_current(): void
    {
        $this->saveYear();

        $this->assertNull((new SchoolCalendar)->status(Carbon::parse('2031-12-15')));
        $this->assertSame(2031, (new SchoolCalendar)->currentYear(Carbon::parse('2032-01-02'))->year);
    }

    public function test_with_no_calendar_nothing_is_shown_and_nothing_breaks(): void
    {
        $this->assertNull((new SchoolCalendar)->status());
        $this->assertNull((new SchoolCalendar)->currentYear());

        $this->signInAsTeacher();
        $this->get('/')->assertOk()->assertDontSee('teos-calendar-line');
    }

    public function test_teachers_see_the_line_on_home(): void
    {
        $this->saveYear();
        $this->travelTo(Carbon::parse('2031-05-13 09:00'));
        $this->signIn(User::factory()->create());

        $this->get('/')->assertOk()->assertSee(__('calendar.now_term', ['number' => 2, 'week' => 3]));
    }
}
