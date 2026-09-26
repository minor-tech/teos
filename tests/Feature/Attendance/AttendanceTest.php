<?php

// tests/Feature/Attendance/AttendanceTest.php

namespace Tests\Feature\Attendance;

use App\Enums\AttendanceStatus;
use App\Enums\Role;
use App\Models\AcademicYear;
use App\Models\AttendanceChange;
use App\Models\AttendanceMark;
use App\Models\AttendanceRegister;
use App\Models\Learner;
use App\Models\LearningArea;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Term;
use App\Models\User;
use App\Services\Reminders\ReminderEngine;
use App\Support\Today\TodayStats;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Carbon;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class AttendanceTest extends TestCase
{
    /** A Monday. */
    private const MONDAY = '2026-09-28';

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse(self::MONDAY.' 09:00'));
    }

    private function switchTo(User $user): User
    {
        $this->app['auth']->forgetGuards();
        $this->flushSession();

        return $this->signIn($user->fresh());
    }

    private function addClass(array $input = []): SchoolClass
    {
        $this->postJson('/classes', ['grade' => 7, 'stream' => 'East', 'year' => 2026, ...$input])->assertOk();

        return SchoolClass::acrossSchools()->latest('id')->firstOrFail();
    }

    /**
     * @return list<Learner>
     */
    private function addLearners(SchoolClass $class): array
    {
        $learners = [];
        foreach ([['0001', 'Amani', 'Otieno'], ['0002', 'Brian', 'Kiprop'], ['0003', 'Chebet', 'Wanjiru']] as [$adm, $first, $last]) {
            $this->postJson('/learners', ['class_id' => $class->id, 'admission_number' => $adm, 'first_name' => $first, 'last_name' => $last, 'gender' => 'female'])->assertOk();
            $learners[] = Learner::acrossSchools()->latest('id')->firstOrFail();
        }

        return $learners;
    }

    /**
     * @param  array<int, string>  $marks  learner id => status
     */
    private function mark(SchoolClass $class, array $marks = [], string $date = self::MONDAY): TestResponse
    {
        return $this->putJson(route('attendance.update', $class), ['date' => $date, 'marks' => $marks]);
    }

    /**
     * @return array<int, string> learner id => status
     */
    private function marks(SchoolClass $class, string $date = self::MONDAY): array
    {
        $register = AttendanceRegister::acrossSchools()->where('school_class_id', $class->id)->whereDate('date', $date)->sole();

        return AttendanceMark::query()->where('attendance_register_id', $register->id)->get()->mapWithKeys(fn ($mark) => [$mark->learner_id => $mark->status->value])->all();
    }

    private function term(string $starts, string $ends, ?array $halfTerm = null): void
    {
        $year = AcademicYear::query()->where('year', 2026)->first() ?? tap(new AcademicYear)->forceFill(['year' => 2026]);
        $year->save();
        (new Term)->forceFill([
            'academic_year_id' => $year->id, 'number' => Term::query()->count() + 1, 'starts_on' => $starts, 'ends_on' => $ends,
            'half_term_starts_on' => $halfTerm[0] ?? null, 'half_term_ends_on' => $halfTerm[1] ?? null,
        ])->save();
    }

    // --- Marking ------------------------------------------------------------------------------

    public function test_everyone_starts_present_and_only_the_exceptions_are_tapped(): void
    {
        $teacher = $this->signInAsTeacher();
        $class = $this->addClass();
        [$amani, $brian, $chebet] = $this->addLearners($class);

        $this->get(route('attendance.index'))->assertOk()->assertSee('Grade 7 East')->assertSee(__('attendance.not_marked'));
        $this->get(route('attendance.show', $class))->assertOk()
            ->assertSee('Amani Otieno')
            ->assertSee('id="mark-'.$amani->id.'-present"', false)
            ->assertSee(__('attendance.all_present'));

        $this->mark($class, [$brian->id => 'absent', $chebet->id => 'late'])
            ->assertOk()
            ->assertJson(['message' => __('attendance.saved', ['class' => 'Grade 7 East', 'present' => 1, 'absent' => 1, 'late' => 1, 'excused' => 0])]);

        $this->assertSame([$amani->id => 'present', $brian->id => 'absent', $chebet->id => 'late'], $this->marks($class));
        $register = AttendanceRegister::acrossSchools()->sole();
        $this->assertSame([$teacher->id, $teacher->id], [$register->marked_by, $register->owner_id]);
        $this->assertSame(0, AttendanceChange::query()->count(), 'The first marking is not a change.');

        $this->get(route('attendance.index'))->assertSee(__('attendance.marked'));
        $this->mark($class, [$brian->id => 'sleeping'])->assertStatus(422)->assertJsonValidationErrors('marks.'.$brian->id);
    }

    public function test_corrections_record_who_changed_what_and_when(): void
    {
        $school = School::factory()->claimed()->create();
        $this->signInAsSchoolAdmin($school);
        $classTeacher = $this->userWithRole(Role::Teacher, ['school_id' => $school->id, 'name' => 'Class Teacher']);
        $subjectTeacher = $this->userWithRole(Role::Teacher, ['school_id' => $school->id, 'name' => 'Subject Teacher']);
        $class = $this->addClass(['class_teacher_id' => $classTeacher->id]);
        [, $brian] = $this->addLearners($class);
        $area = new LearningArea;
        $area->forceFill(['school_id' => $school->id, 'grade' => 7, 'name' => 'Mathematics'])->save();
        $this->postJson('/assignments', ['class_id' => $class->id, 'teacher_id' => $subjectTeacher->id, 'learning_area_ids' => [$area->id]])->assertOk();

        $this->switchTo($classTeacher);
        $this->mark($class, [$brian->id => 'absent'])->assertOk();

        $this->switchTo($subjectTeacher);
        $this->mark($class, [$brian->id => 'late'])->assertOk();

        $change = AttendanceChange::query()->sole();
        $this->assertSame([AttendanceStatus::Absent, AttendanceStatus::Late, $subjectTeacher->id], [$change->from_status, $change->to_status, $change->user_id]);
        $this->assertSame($subjectTeacher->id, AttendanceRegister::acrossSchools()->sole()->updated_by);
        $this->get(route('attendance.show', $class))->assertSee('Brian Kiprop: Absent → Late, by Subject Teacher', false);
    }

    public function test_only_the_class_teacher_the_classes_teachers_and_the_school_admin_mark_it(): void
    {
        $school = School::factory()->claimed()->create();
        $this->signInAsSchoolAdmin($school);
        $class = $this->addClass();
        $this->addLearners($class);
        $this->mark($class)->assertOk();

        $this->switchTo($this->userWithRole(Role::Teacher, ['school_id' => $school->id]));
        $this->get(route('attendance.index'))->assertOk()->assertSee(__('attendance.no_classes'));
        $this->get(route('attendance.show', $class))->assertForbidden();
        $this->mark($class)->assertForbidden();

        $this->switchTo($this->userWithRole(Role::Teacher));
        $this->get(route('attendance.show', $class))->assertNotFound();
        $this->get(route('attendance.summary', $class))->assertNotFound();
        $this->get(route('attendance.print', $class))->assertNotFound();
    }

    // --- Which days ----------------------------------------------------------------------------

    public function test_no_register_on_weekends_future_days_or_another_year(): void
    {
        $this->signInAsTeacher();
        $class = $this->addClass();
        $this->addLearners($class);

        $this->mark($class, [], '2026-09-27')->assertStatus(422)->assertJsonValidationErrors(['date' => __('attendance.days.weekend')]);
        $this->mark($class, [], '2026-09-29')->assertStatus(422)->assertJsonValidationErrors(['date' => __('attendance.days.future')]);
        $this->mark($class, [], '2025-09-29')->assertStatus(422)->assertJsonValidationErrors('date');
        $this->mark($class, [], 'not-a-date')->assertStatus(422)->assertJsonValidationErrors('date');
        $this->mark($class, [], '2026-09-25')->assertOk();

        $this->get(route('attendance.show', [$class, 'date' => '2026-09-27']))->assertOk()->assertSee(__('attendance.days.weekend'))->assertDontSee(__('attendance.save'));
    }

    public function test_registers_follow_the_current_terms_dates(): void
    {
        $this->signInAsTeacher();
        $class = $this->addClass();
        $this->addLearners($class);
        $this->term('2026-08-24', '2026-10-30', ['2026-09-21', '2026-09-25']);

        $this->mark($class, [], '2026-08-21')->assertStatus(422)->assertJsonValidationErrors(['date' => __('attendance.days.outside_term')]);
        $this->mark($class, [], '2026-09-22')->assertStatus(422)->assertJsonValidationErrors(['date' => __('attendance.days.half_term')]);
        $this->mark($class)->assertOk();

        $this->travelTo(Carbon::parse('2026-11-09 09:00'));
        $this->app->forgetScopedInstances();
        $this->mark($class, [], '2026-11-09')->assertStatus(422)->assertJsonValidationErrors(['date' => __('attendance.days.holiday')]);
        $this->get(route('attendance.index'))->assertSee(__('attendance.days.holiday'));
    }

    // --- Totals, print, export ----------------------------------------------------------------

    public function test_totals_rates_and_absence_streaks_are_worked_out(): void
    {
        $this->signInAsTeacher();
        $class = $this->addClass();
        [$amani, $brian] = $this->addLearners($class);

        $this->travelTo(Carbon::parse('2026-10-01 12:00')); // Thursday
        foreach (['2026-09-28', '2026-09-29', '2026-09-30'] as $date) {
            $this->mark($class, [$brian->id => 'absent', $amani->id => $date === '2026-09-29' ? 'late' : 'present'], $date)->assertOk();
        }

        $this->get(route('attendance.summary', [$class, 'period' => 'week']))->assertOk()
            ->assertSee('data-teos-streak', false)
            ->assertSee(__('attendance.streak', ['count' => 3]))
            ->assertSee(trans_choice('attendance.days_open', 1, ['count' => 1]))
            ->assertSee('67%'); // 6 of 9 marks were present or late

        $this->get(route('attendance.summary', [$class, 'period' => 'term']))->assertOk();
        $this->get(route('attendance.summary', [$class, 'period' => 'month']))->assertOk();
    }

    public function test_the_month_prints_and_exports(): void
    {
        $this->signInAsTeacher();
        $class = $this->addClass();
        [, $brian] = $this->addLearners($class);
        $this->mark($class, [$brian->id => 'absent'])->assertOk();

        $this->get(route('attendance.print', [$class, 'month' => '2026-09']))->assertOk()
            ->assertSee(__('attendance.print.title', ['class' => 'Grade 7 East', 'month' => 'September 2026']))
            ->assertSee('class="teos-print"', false)
            ->assertDontSee('teos-bottomnav', false)
            ->assertSeeInOrder(['Brian Kiprop', 'A']);

        $csv = $this->get(route('attendance.export', [$class, 'month' => '2026-09']))->assertOk()->assertDownload('register-grade-7-east-2026-09.csv')->streamedContent();
        $this->assertStringContainsString('0002,"Brian Kiprop"', str_replace('Brian Kiprop,', '"Brian Kiprop",', $csv));
        $this->assertMatchesRegularExpression('/0002,.?Brian Kiprop.?,(,)*A/', $csv);
    }

    // --- Today, reminders, learners -------------------------------------------------------------

    public function test_the_class_teacher_is_reminded_and_sees_it_on_today_until_it_is_marked(): void
    {
        $teacher = $this->signInAsTeacher();
        $class = $this->addClass();
        $this->addLearners($class);

        $this->get('/')->assertSee(__('today.register_not_marked', ['class' => 'Grade 7 East']));

        $engine = app(ReminderEngine::class);
        $this->assertSame(0, $engine->run(Carbon::parse(self::MONDAY.' 09:59')));
        $this->assertSame(1, $engine->run(Carbon::parse(self::MONDAY.' 10:00')));
        $this->assertSame(__('reminders.attendance', ['class' => 'Grade 7 East']), DatabaseNotification::query()->sole()->data['title']);

        $this->mark($class)->assertOk();
        $this->get('/')->assertDontSee(__('today.register_not_marked', ['class' => 'Grade 7 East']));
        $this->assertSame(0, $engine->run(Carbon::parse('2026-09-29 10:00')), 'Tuesday: not marked yet, but it is after the test\'s "now".');
    }

    public function test_today_shows_present_today_with_the_last_five_school_days_and_a_real_trend(): void
    {
        $teacher = $this->signInAsTeacher();
        $class = $this->addClass();
        [, $brian] = $this->addLearners($class);

        $this->get('/')->assertSee(trans_choice('today.stats.registers', 1, ['marked' => 0, 'classes' => 1]))->assertSee(__('today.stats.no_days'));

        // Today (Monday): 2 of 3 present. No earlier days yet, so no trend.
        $this->mark($class, [$brian->id => 'absent'])->assertOk();
        $this->get('/')->assertOk()
            ->assertSee(trans_choice('today.stats.registers', 1, ['marked' => 1, 'classes' => 1]))
            ->assertSee('teos-mini-bar is-today', false)
            ->assertDontSee(__('today.trend.vs_last_week'));

        $stats = TodayStats::for($teacher->fresh());
        $this->assertSame(67, $stats['attendance']['rate']);
        $this->assertSame(['Tue', 'Wed', 'Thu', 'Fri', 'Mon'], array_column($stats['attendance']['days'], 'label'));
        $this->assertSame([null, null, null, null, 67], array_column($stats['attendance']['days'], 'rate'));
        $this->assertNull($stats['attendance']['trend']);

        // Last Monday everyone was there: today is 33 points down on the five school days before, shown in red.
        $this->mark($class, [], '2026-09-21')->assertOk();
        $this->assertSame(-33, TodayStats::for($teacher->fresh())['attendance']['trend']);
        $this->get('/')->assertSee(__('today.trend.vs_last_week'))->assertSee('teos-trend is-bad', false);
    }

    public function test_a_learner_in_a_register_cannot_be_deleted(): void
    {
        $this->signInAsTeacher();
        $class = $this->addClass();
        [$amani] = $this->addLearners($class);
        $this->mark($class)->assertOk();

        $this->deleteJson(route('learners.destroy', $amani))->assertStatus(422)->assertJsonValidationErrors(['learner' => __('learners.has_attendance')]);
        $this->assertNotNull($amani->fresh());
    }
}
