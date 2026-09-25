<?php

// tests/Feature/Reminders/RemindersTest.php

namespace Tests\Feature\Reminders;

use App\Enums\Role;
use App\Enums\ScanKind;
use App\Enums\ScanStatus;
use App\Models\AcademicYear;
use App\Models\LearningArea;
use App\Models\Scan;
use App\Models\SchoolClass;
use App\Models\Term;
use App\Models\User;
use App\Notifications\ReminderNotification;
use App\Services\Reminders\ReminderEngine;
use App\Support\Timetable\MyTimetable;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class RemindersTest extends TestCase
{
    /** A Monday in term time. */
    private const MONDAY = '2026-09-28';

    private function teacherWithLesson(int $lesson = 3, array $attributes = []): User
    {
        $teacher = $this->signIn($this->userWithRole(Role::Teacher, $attributes));
        $this->postJson('/classes', ['grade' => 7, 'stream' => 'East', 'year' => 2026])->assertOk();
        $class = SchoolClass::acrossSchools()->latest('id')->firstOrFail();
        $area = new LearningArea;
        $area->forceFill(['school_id' => $teacher->school_id, 'grade' => 7, 'name' => 'Mathematics'])->save();
        $this->postJson('/assignments', ['class_id' => $class->id, 'learning_area_ids' => [$area->id]])->assertOk();
        $this->putJson(route('timetable.days.update', 1), ['lessons' => [$lesson => MyTimetable::key($class->id, $area->id)]])->assertOk();

        return $teacher;
    }

    private function runAt(string $time, string $date = self::MONDAY): int
    {
        $now = Carbon::parse($date.' '.$time);
        $this->travelTo($now);
        // Each scheduler run is a fresh process; forget what the calendar remembered.
        $this->app->forgetScopedInstances();

        return app(ReminderEngine::class)->run($now);
    }

    /**
     * @return list<string>
     */
    private function inApp(User $user): array
    {
        return DatabaseNotification::query()->where('notifiable_id', $user->id)->orderBy('created_at')->get()->map(fn ($n) => $n->data['title'])->all();
    }

    private function termAround(string $date, ?array $halfTerm = null): void
    {
        $year = AcademicYear::query()->where('year', 2026)->first() ?? tap(new AcademicYear)->forceFill(['year' => 2026]);
        $year->save();
        $term = new Term;
        $term->forceFill([
            'academic_year_id' => $year->id, 'number' => 3,
            'starts_on' => Carbon::parse($date)->subWeeks(3), 'ends_on' => Carbon::parse($date)->addWeeks(6),
            'half_term_starts_on' => $halfTerm[0] ?? null, 'half_term_ends_on' => $halfTerm[1] ?? null,
        ])->save();
    }

    // --- Next lesson ---------------------------------------------------------------------------

    public function test_the_next_lesson_is_announced_ten_minutes_before_once(): void
    {
        $teacher = $this->teacherWithLesson(3); // lesson 3 starts at 09:30

        $this->assertSame(0, $this->runAt('09:19'));
        $this->assertSame(1, $this->runAt('09:20'));
        $this->assertSame(0, $this->runAt('09:21'), 'Never twice.');
        $this->assertSame([__('reminders.next_lesson', ['lesson' => 'Grade 7 East · Mathematics', 'time' => '09:30'])], $this->inApp($teacher));

        // Tuesday has no lesson in this timetable.
        $this->assertSame(0, $this->runAt('09:20', '2026-09-29'));
    }

    public function test_a_late_scheduler_still_sends_within_the_grace_minutes_but_not_after_the_lesson_starts(): void
    {
        $teacher = $this->teacherWithLesson(3);

        $this->assertSame(0, $this->runAt('09:26'), 'More than 5 minutes late: skipped.');
        $this->assertSame([], $this->inApp($teacher));
        $this->assertSame(1, $this->runAt('09:24', '2026-10-05'));
    }

    public function test_the_teacher_chooses_how_early_or_turns_it_off(): void
    {
        $teacher = $this->teacherWithLesson(3);
        $teacher->forceFill(['reminder_settings' => ['next_lesson_minutes' => 15]])->save();
        $this->assertSame(1, $this->runAt('09:15'));

        $teacher->forceFill(['reminder_settings' => ['next_lesson' => false]])->save();
        $this->assertSame(0, $this->runAt('09:15', '2026-10-05'));
    }

    public function test_no_lesson_reminders_on_holidays_half_term_or_non_school_days(): void
    {
        $teacher = $this->teacherWithLesson(3);

        $this->termAround('2026-11-30'); // the Monday is before this term: a holiday
        $this->assertSame(0, $this->runAt('09:20'));

        Term::query()->delete();
        $this->termAround(self::MONDAY, [self::MONDAY, '2026-10-02']);
        $this->assertSame(0, $this->runAt('09:20'), 'Half-term.');

        Term::query()->delete();
        $teacher->school->forceFill(['school_day' => ['days' => [2, 3, 4, 5]]])->save();
        $this->assertSame(0, $this->runAt('09:20'), 'Monday is not a school day at this school.');
    }

    public function test_quiet_hours_and_inactive_teachers_get_nothing(): void
    {
        $teacher = $this->teacherWithLesson(3);
        $teacher->forceFill(['reminder_settings' => ['quiet_start' => '09:00', 'quiet_end' => '10:00']])->save();
        $this->assertSame(0, $this->runAt('09:20'));

        $teacher->forceFill(['reminder_settings' => null, 'is_active' => false])->save();
        $this->assertSame(0, $this->runAt('09:20', '2026-10-05'));
    }

    // --- Scans and the morning summary --------------------------------------------------------

    public function test_a_scan_ready_to_check_is_announced_once_after_fifteen_minutes(): void
    {
        $teacher = $this->signInAsTeacher();
        $scan = (new Scan)->forceFill([
            'school_id' => $teacher->school_id, 'user_id' => $teacher->id, 'kind' => ScanKind::ClassList->value,
            'status' => ScanStatus::Ready->value, 'pages' => 1, 'read_at' => Carbon::parse(self::MONDAY.' 12:00'),
        ]);
        $scan->save();

        $this->assertSame(0, $this->runAt('12:10'));
        $this->assertSame(1, $this->runAt('12:15'));
        $this->assertSame(0, $this->runAt('12:40'));
        $this->assertSame([__('reminders.scan_ready', ['kind' => ScanKind::ClassList->label()])], $this->inApp($teacher));
    }

    public function test_the_morning_summary_is_emailed_to_teachers_with_an_address(): void
    {
        Notification::fake();
        $withEmail = $this->teacherWithLesson(2, ['email' => 'amani@example.com']);
        $this->app['auth']->forgetGuards();
        $withoutEmail = $this->teacherWithLesson(2, ['email' => null]);

        $this->assertSame(0, $this->runAt('06:29'));
        $this->assertSame(1, $this->runAt('06:30'));

        Notification::assertSentTo($withEmail, ReminderNotification::class, function (ReminderNotification $notification, array $channels) {
            return $channels === ['mail'] && str_contains(implode("\n", $notification->lines), '08:40  Grade 7 East · Mathematics');
        });
        Notification::assertNotSentTo($withoutEmail, ReminderNotification::class);

        // A chosen address overrides the account's; turning it off stops it.
        $withoutEmail->forceFill(['reminder_settings' => ['email' => 'kamau@example.com']])->save();
        $this->assertSame('kamau@example.com', $withoutEmail->fresh()->routeNotificationForMail());
        $withEmail->forceFill(['reminder_settings' => ['morning_summary' => false]])->save();
        $this->assertSame(1, $this->runAt('06:30', '2026-10-05'));
    }

    // --- Screens --------------------------------------------------------------------------------

    public function test_reminders_are_listed_opened_and_private(): void
    {
        $teacher = $this->teacherWithLesson(3);
        $this->runAt('09:20');
        $reminder = DatabaseNotification::query()->sole();

        $this->get('/')->assertSee('teos-nav-count', false);
        $this->get(route('reminders.index'))->assertOk()->assertSee('Next: Grade 7 East · Mathematics at 09:30')->assertSee('teos-reminder-unread', false);
        $this->get(route('reminders.open', $reminder->id))->assertRedirect(route('timetable.today'));
        $this->assertNotNull($reminder->fresh()->read_at);

        $this->app['auth']->forgetGuards();
        $this->signInAsTeacher();
        $this->get(route('reminders.open', $reminder->id))->assertNotFound();
        $this->get(route('reminders.index'))->assertOk()->assertSee(__('reminders.none'));
    }

    public function test_the_teacher_saves_their_reminder_settings(): void
    {
        $teacher = $this->signInAsTeacher();
        $this->get(route('reminders.settings'))->assertOk()->assertSee(__('reminders.types.morning_summary'));

        $input = [
            'next_lesson' => '1', 'next_lesson_minutes' => 5, 'attendance' => '0', 'attendance_time' => '09:30',
            'scans_waiting' => '1', 'task_due' => '1', 'morning_summary' => '1', 'morning_summary_time' => '05:45',
            'quiet_start' => '19:00', 'quiet_end' => '05:30', 'email' => 'me@example.com',
        ];
        $this->putJson(route('reminders.settings.update'), $input)->assertOk();

        $saved = $teacher->fresh()->reminder_settings;
        $this->assertSame([5, false, '05:45', 'me@example.com'], [$saved['next_lesson_minutes'], $saved['attendance'], $saved['morning_summary_time'], $saved['email']]);

        $this->putJson(route('reminders.settings.update'), [...$input, 'next_lesson_minutes' => 7, 'email' => 'nope'])
            ->assertStatus(422)->assertJsonValidationErrors(['next_lesson_minutes', 'email']);
    }

    public function test_the_today_screen_shows_the_lesson_now_and_what_is_waiting(): void
    {
        $teacher = $this->teacherWithLesson(3);
        (new Scan)->forceFill([
            'school_id' => $teacher->school_id, 'user_id' => $teacher->id, 'kind' => ScanKind::ClassList->value,
            'status' => ScanStatus::Ready->value, 'pages' => 1, 'read_at' => now(),
        ])->save();

        $this->travelTo(Carbon::parse(self::MONDAY.' 09:40'));
        $this->get('/')->assertOk()
            ->assertSee(__('timetable.now'))
            ->assertSee('Grade 7 East · Mathematics')
            ->assertSee(trans_choice('today.scans_waiting', 1, ['count' => 1]));

        $this->get(route('more'))->assertOk()->assertSee(__('classes.nav'))->assertSee(__('reminders.settings.title'));
    }

    public function test_the_command_and_the_clean_up_run(): void
    {
        $this->teacherWithLesson(3);
        $this->travelTo(Carbon::parse(self::MONDAY.' 09:20:30'));
        $this->artisan('teos:send-reminders')->assertSuccessful();
        $this->assertSame(1, DatabaseNotification::query()->count());

        DatabaseNotification::query()->update(['read_at' => now()]);
        $this->travel(31)->days();
        $this->artisan('teos:prune-reminders')->assertSuccessful();
        $this->assertSame(0, DatabaseNotification::query()->count());
    }
}
