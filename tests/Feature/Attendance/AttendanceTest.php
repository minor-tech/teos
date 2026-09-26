<?php

// tests/Feature/Attendance/AttendanceTest.php

namespace Tests\Feature\Attendance;

use App\Enums\AttendanceStatus;
use App\Enums\Role;
use App\Models\AcademicYear;
use App\Models\AttendanceBook;
use App\Models\AttendanceChange;
use App\Models\AttendanceMark;
use App\Models\AttendanceRegister;
use App\Models\Learner;
use App\Models\LearningArea;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\TeachingAssignment;
use App\Models\Term;
use App\Models\User;
use App\Services\Reminders\ReminderEngine;
use App\Support\Attendance\Register;
use App\Support\Attendance\RegisterGrid;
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
     * Three learners; admission numbers put Chebet first on the register.
     *
     * @return list<Learner> Amani, Brian, Chebet
     */
    private function addLearners(SchoolClass $class): array
    {
        $learners = [];
        foreach ([['0010', 'Amani', 'Otieno'], ['0020', 'Brian', 'Kiprop'], ['0003', 'Chebet', 'Wanjiru']] as [$adm, $first, $last]) {
            $this->postJson('/learners', ['class_id' => $class->id, 'admission_number' => $adm, 'first_name' => $first, 'last_name' => $last, 'gender' => 'female'])->assertOk();
            $learners[] = Learner::acrossSchools()->latest('id')->firstOrFail();
        }

        return $learners;
    }

    /**
     * A learning area taught in the class by this teacher.
     */
    private function teach(SchoolClass $class, User $teacher, string $name = 'Mathematics'): LearningArea
    {
        $area = new LearningArea;
        $area->forceFill(['school_id' => $class->school_id, 'grade' => 7, 'name' => $name])->save();
        (new TeachingAssignment)->forceFill([
            'school_id' => $class->school_id, 'owner_id' => $class->owner_id, 'teacher_id' => $teacher->id,
            'school_class_id' => $class->id, 'learning_area_id' => $area->id,
        ])->save();

        return $area;
    }

    /**
     * @param  array<int, string>  $marks  learner id => status (only the absent, late and excused)
     */
    private function mark(SchoolClass $class, array $marks = [], string $date = self::MONDAY, ?LearningArea $area = null): TestResponse
    {
        return $this->putJson(route('attendance.update', array_filter(['class' => $class->id, 'area' => $area?->id])), ['date' => $date, 'marks' => $marks]);
    }

    /**
     * @return array<int, string> learner id => status
     */
    private function marks(SchoolClass $class, string $date = self::MONDAY, ?LearningArea $area = null): array
    {
        $book = AttendanceBook::lookup($class, $area);
        $day = AttendanceRegister::acrossSchools()->where('attendance_book_id', $book->id)->whereDate('date', $date)->sole();

        return AttendanceMark::query()->where('attendance_register_id', $day->id)->get()->mapWithKeys(fn ($mark) => [$mark->learner_id => $mark->status->value])->all();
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

    // --- Marking a day ------------------------------------------------------------------------

    public function test_saving_the_absent_list_marks_everyone_else_present(): void
    {
        $teacher = $this->signInAsTeacher();
        $class = $this->addClass();
        [$amani, $brian, $chebet] = $this->addLearners($class);

        $this->get(route('attendance.show', $class))->assertOk()
            ->assertSee(__('attendance.today.heading', ['date' => 'Monday 28 September']))
            ->assertSee(__('attendance.today.search'))
            ->assertSee(__('attendance.today.summary', ['present' => 3, 'absent' => 0, 'late' => 0, 'excused' => 0]))
            ->assertSee(__('attendance.today.everyone'));

        $this->mark($class, [$brian->id => 'absent', $chebet->id => 'late'])
            ->assertOk()
            ->assertJson(['message' => __('attendance.saved', ['register' => 'Grade 7 East · '.__('attendance.class_register'), 'present' => 1, 'absent' => 1, 'late' => 1, 'excused' => 0])]);

        $this->assertSame([$amani->id => 'present', $brian->id => 'absent', $chebet->id => 'late'], $this->marks($class));
        $book = AttendanceBook::acrossSchools()->sole();
        $this->assertNull($book->learning_area_id, 'The class teacher\'s register is the Class register.');
        $day = AttendanceRegister::acrossSchools()->sole();
        $this->assertSame([$teacher->id, $book->id], [$day->marked_by, $day->attendance_book_id]);
        $this->assertSame(0, AttendanceChange::query()->count(), 'The first marking is not a change.');

        // Today's column is filled, and the absent list comes back to change it.
        $this->get(route('attendance.show', $class))->assertOk()
            ->assertSee('teos-marking-chip is-absent', false)
            ->assertSee('teos-marking-chip is-late', false)
            ->assertSee(__('attendance.today.summary', ['present' => 1, 'absent' => 1, 'late' => 1, 'excused' => 0]))
            ->assertSee('data-status="absent"', false);

        $this->mark($class, [$brian->id => 'sleeping'])->assertStatus(422)->assertJsonValidationErrors('marks.'.$brian->id);
    }

    public function test_everyone_is_present_saves_with_no_absentees(): void
    {
        $this->signInAsTeacher();
        $class = $this->addClass();
        [$amani, $brian, $chebet] = $this->addLearners($class);

        $this->mark($class)->assertOk();

        $this->assertSame([$amani->id => 'present', $brian->id => 'present', $chebet->id => 'present'], $this->marks($class));
        $this->get(route('attendance.index'))->assertSee(__('attendance.marked'));
    }

    public function test_changing_the_list_after_saving_switches_statuses_and_records_each_change(): void
    {
        $school = School::factory()->claimed()->create();
        $this->signInAsSchoolAdmin($school);
        $classTeacher = $this->userWithRole(Role::Teacher, ['school_id' => $school->id, 'name' => 'Class Teacher']);
        $class = $this->addClass(['class_teacher_id' => $classTeacher->id]);
        [, $brian] = $this->addLearners($class);

        $this->switchTo($classTeacher);
        $this->mark($class, [$brian->id => 'absent'])->assertOk();

        // The chip tapped from A to L, then E: each save is recorded with who and when.
        $this->mark($class, [$brian->id => 'late'])->assertOk();
        $this->mark($class, [$brian->id => 'excused'])->assertOk();
        $this->assertSame('excused', $this->marks($class)[$brian->id]);
        $this->assertSame(
            [['absent', 'late'], ['late', 'excused']],
            AttendanceChange::query()->orderBy('id')->get()->map(fn ($change) => [$change->from_status->value, $change->to_status->value])->all(),
        );
        $this->assertSame($classTeacher->id, AttendanceRegister::acrossSchools()->sole()->updated_by);
        $this->get(route('attendance.show', $class))->assertSee('Brian Kiprop: Late → Excused, by Class Teacher', false);
    }

    public function test_a_past_marked_day_is_corrected_one_cell_at_a_time(): void
    {
        $teacher = $this->signInAsTeacher();
        $class = $this->addClass();
        [$amani, $brian] = $this->addLearners($class);
        $this->mark($class, [$brian->id => 'absent'], '2026-09-24')->assertOk();

        $this->putJson(route('attendance.update', $class), ['date' => '2026-09-24', 'learner' => $brian->id, 'status' => 'present'])
            ->assertOk()->assertJson(['message' => __('attendance.corrected', ['date' => 'Thu 24 Sep'])]);

        $this->assertSame('present', $this->marks($class, '2026-09-24')[$brian->id]);
        $this->assertSame('present', $this->marks($class, '2026-09-24')[$amani->id], 'Only the tapped cell changes.');
        $change = AttendanceChange::query()->sole();
        $this->assertSame([AttendanceStatus::Absent, AttendanceStatus::Present, $teacher->id], [$change->from_status, $change->to_status, $change->user_id]);

        // A day never marked has no cells to change: it is marked whole first.
        $this->putJson(route('attendance.update', $class), ['date' => '2026-09-23', 'learner' => $brian->id, 'status' => 'absent'])
            ->assertStatus(422)->assertJsonValidationErrors(['date' => __('attendance.day_not_marked')]);
        $this->putJson(route('attendance.update', $class), ['date' => '2026-09-24', 'learner' => $brian->id, 'status' => 'asleep'])
            ->assertStatus(422)->assertJsonValidationErrors('status');

        // The unmarked past day opens for marking from the grid.
        $this->get(route('attendance.show', [$class, 'date' => '2026-09-23']))->assertOk()
            ->assertSee(__('attendance.today.heading_day', ['date' => 'Wednesday 23 September']));
    }

    // --- Which days ----------------------------------------------------------------------------

    public function test_no_marking_on_weekends_future_days_or_another_year(): void
    {
        $this->signInAsTeacher();
        $class = $this->addClass();
        $this->addLearners($class);

        $this->mark($class, [], '2026-09-27')->assertStatus(422)->assertJsonValidationErrors(['date' => __('attendance.days.weekend')]);
        $this->mark($class, [], '2026-09-29')->assertStatus(422)->assertJsonValidationErrors(['date' => __('attendance.days.future')]);
        $this->mark($class, [], '2025-09-29')->assertStatus(422)->assertJsonValidationErrors('date');
        $this->mark($class, [], 'not-a-date')->assertStatus(422)->assertJsonValidationErrors('date');
        $this->mark($class, [], '2026-09-25')->assertOk();

        // On a Saturday the marking area says so and has nothing to save.
        $this->travelTo(Carbon::parse('2026-10-03 09:00'));
        $this->get(route('attendance.show', $class))->assertOk()
            ->assertSee(__('attendance.days.weekend'))
            ->assertDontSee(__('attendance.today.save'));
    }

    public function test_no_marking_outside_the_terms_dates_in_half_term_or_on_holiday(): void
    {
        $this->signInAsTeacher();
        $class = $this->addClass();
        $this->addLearners($class);
        $this->term('2026-08-24', '2026-10-30', ['2026-09-21', '2026-09-25']);

        $this->mark($class, [], '2026-08-21')->assertStatus(422)->assertJsonValidationErrors(['date' => __('attendance.days.outside_term')]);
        $this->mark($class, [], '2026-09-22')->assertStatus(422)->assertJsonValidationErrors(['date' => __('attendance.days.half_term')]);
        $this->mark($class)->assertOk();

        // Week 1 is the week the term starts; the half-term week is greyed out.
        $grid = app(RegisterGrid::class)->build(new Register($class), 1);
        $this->assertSame(['2026-08-24', 1, 'open'], [$grid['weeks'][0]['days'][0]['date']->toDateString(), $grid['weeks'][0]['number'], $grid['weeks'][0]['days'][0]['state']]);
        $current = app(RegisterGrid::class)->build(new Register($class));
        $this->assertSame([2, 5], [$current['block'], $current['weeks'][0]['number']], 'Today (28 September) is in week 6: weeks 5-8.');
        $this->assertSame(['out', 'out', 'out', 'out', 'out'], array_column($current['weeks'][0]['days'], 'state'), 'Week 5 is half-term.');

        $this->travelTo(Carbon::parse('2026-11-09 09:00'));
        $this->app->forgetScopedInstances();
        $this->mark($class, [], '2026-11-09')->assertStatus(422)->assertJsonValidationErrors(['date' => __('attendance.days.holiday')]);
        $this->get(route('attendance.index'))->assertSee(__('attendance.days.holiday'));
        $this->get(route('attendance.show', $class))->assertOk()->assertSee(__('attendance.days.holiday'))->assertDontSee(__('attendance.today.save'));
    }

    // --- The grid -------------------------------------------------------------------------------

    public function test_the_grid_shows_four_weeks_weekly_totals_and_the_number_present_each_day(): void
    {
        $this->signInAsTeacher();
        $class = $this->addClass();
        [$amani, $brian, $chebet] = $this->addLearners($class);
        $this->term('2026-09-07', '2026-11-20');

        $this->mark($class, [$brian->id => 'absent'], '2026-09-21')->assertOk();
        $this->mark($class, [$brian->id => 'late', $chebet->id => 'excused'], '2026-09-22')->assertOk();
        $this->mark($class, [], '2026-09-24')->assertOk();
        $this->mark($class, [$amani->id => 'absent'])->assertOk(); // today, Monday 28 September (week 4)

        $grid = app(RegisterGrid::class)->build(new Register($class));
        $this->assertSame([1, 1, 3, 3], [$grid['block'], $grid['weeks'][0]['number'], $grid['weeks'][2]['number'], $grid['blocks']]);

        // Rows in admission-number order: Chebet (0003), Amani (0010), Brian (0020).
        $this->assertSame([$chebet->id, $amani->id, $brian->id], $grid['learners']->pluck('id')->all());

        // Week 3 (21-25 September): Amani 3 of 3 marked days, Brian 2 (late counts), Chebet 2 (excused doesn't).
        $this->assertSame([3, 2, 2], [$grid['week_totals'][$amani->id][3], $grid['week_totals'][$brian->id][3], $grid['week_totals'][$chebet->id][3]]);
        $this->assertSame([2, 2, 3], [$grid['day_totals']['2026-09-21'], $grid['day_totals']['2026-09-22'], $grid['day_totals']['2026-09-24']]);
        $this->assertArrayNotHasKey('2026-09-23', $grid['day_totals'], 'Wednesday was never marked.');
        $this->assertNull($grid['week_totals'][$amani->id][1], 'A week with nothing marked has no total.');

        $today = $grid['weeks'][3]['days'][0];
        $this->assertSame([true, true, 'open'], [$today['today'], $today['marked'], $today['state']]);
        $this->assertSame('future', $grid['weeks'][3]['days'][1]['state']);

        $this->get(route('attendance.show', $class))->assertOk()
            ->assertSee(__('attendance.book.weeks', ['from' => 1, 'to' => 4]))
            ->assertSeeInOrder(['Chebet Wanjiru', 'Amani Otieno', 'Brian Kiprop'])
            ->assertSee(__('attendance.book.not_marked_tap'))
            ->assertSee(__('attendance.book.present_row'));
        $this->get(route('attendance.show', [$class, 'block' => 2]))->assertOk()->assertSee(__('attendance.book.weeks', ['from' => 5, 'to' => 8]));
    }

    public function test_the_register_header_is_filled_in_from_what_teos_knows(): void
    {
        $school = School::factory()->claimed()->create(['name' => 'Mwangaza Junior School']);
        $this->signInAsSchoolAdmin($school);
        $teacher = $this->userWithRole(Role::Teacher, ['school_id' => $school->id, 'name' => 'Wanjiku Kamau', 'tsc_number' => '654321']);
        $class = $this->addClass();
        $this->addLearners($class);
        $area = $this->teach($class, $teacher, 'Integrated Science');
        $this->term('2026-09-07', '2026-11-20');

        $this->switchTo($teacher);
        $this->get(route('attendance.show', ['class' => $class->id, 'area' => $area->id]))->assertOk()
            ->assertSeeInOrder([
                __('attendance.book.school'), 'Mwangaza Junior School', __('attendance.book.title'),
                __('attendance.book.teacher'), 'Wanjiku Kamau', __('attendance.book.reg_no'), '654321',
                __('attendance.book.learning_area'), 'Integrated Science', __('attendance.book.term'), '1', __('attendance.book.year'), '2026',
                __('attendance.book.grade'), 'Grade 7 East', __('attendance.book.total_pupils'), '3',
            ]);
    }

    // --- Who sees which register ----------------------------------------------------------------

    public function test_learning_area_registers_are_the_subject_teachers_and_the_class_register_the_class_teachers(): void
    {
        $school = School::factory()->claimed()->create();
        $admin = $this->signInAsSchoolAdmin($school);
        $classTeacher = $this->userWithRole(Role::Teacher, ['school_id' => $school->id]);
        $maths = $this->userWithRole(Role::Teacher, ['school_id' => $school->id]);
        $science = $this->userWithRole(Role::Teacher, ['school_id' => $school->id]);
        $class = $this->addClass(['class_teacher_id' => $classTeacher->id]);
        [, $brian] = $this->addLearners($class);
        $mathsArea = $this->teach($class, $maths, 'Mathematics');
        $scienceArea = $this->teach($class, $science, 'Integrated Science');

        // The maths teacher keeps the maths register only.
        $this->switchTo($maths);
        $this->get(route('attendance.index'))->assertOk()->assertSee('Mathematics')->assertDontSee('Integrated Science')->assertDontSee(__('attendance.class_register'));
        $this->mark($class, [$brian->id => 'absent'], self::MONDAY, $mathsArea)->assertOk();
        $this->get(route('attendance.show', ['class' => $class->id, 'area' => $scienceArea->id]))->assertForbidden();
        $this->mark($class, [], self::MONDAY, $scienceArea)->assertForbidden();
        $this->get(route('attendance.show', $class))->assertForbidden();
        $this->mark($class)->assertForbidden();

        // The class teacher keeps the Class register, not the learning-area ones.
        $this->switchTo($classTeacher);
        $this->get(route('attendance.index'))->assertOk()->assertSee(__('attendance.class_register'))->assertDontSee('Mathematics');
        $this->mark($class)->assertOk();
        $this->get(route('attendance.show', ['class' => $class->id, 'area' => $mathsArea->id]))->assertForbidden();

        // Two registers for the same class and day, each with its own marks.
        $this->assertSame('absent', $this->marks($class, self::MONDAY, $mathsArea)[$brian->id]);
        $this->assertSame('present', $this->marks($class)[$brian->id]);

        // The school admin can open any of them; another school's class is not there at all.
        $this->switchTo($admin);
        $this->get(route('attendance.show', ['class' => $class->id, 'area' => $scienceArea->id]))->assertOk();
        $this->get(route('attendance.index'))->assertSee(__('attendance.school_registers'));

        $this->switchTo($this->userWithRole(Role::Teacher));
        $this->get(route('attendance.show', $class))->assertNotFound();
        $this->get(route('attendance.summary', $class))->assertNotFound();
        $this->get(route('attendance.print', $class))->assertNotFound();
    }

    // --- The old daily registers ----------------------------------------------------------------

    public function test_the_old_daily_registers_become_the_class_teachers_class_register(): void
    {
        $school = School::factory()->claimed()->create();
        $this->signInAsSchoolAdmin($school);
        $classTeacher = $this->userWithRole(Role::Teacher, ['school_id' => $school->id]);
        $class = $this->addClass(['class_teacher_id' => $classTeacher->id]);
        [$amani, $brian] = $this->addLearners($class);

        // Two days saved the old way: one register per class per day, no register book.
        foreach (['2026-09-24' => 'absent', '2026-09-25' => 'late'] as $date => $status) {
            $day = (new AttendanceRegister)->forceFill([
                'school_id' => $school->id, 'owner_id' => $class->owner_id, 'school_class_id' => $class->id,
                'date' => $date, 'marked_by' => $classTeacher->id, 'marked_at' => now(),
            ]);
            $day->save();
            foreach ([$amani->id => 'present', $brian->id => $status] as $learnerId => $value) {
                (new AttendanceMark)->forceFill(['attendance_register_id' => $day->id, 'learner_id' => $learnerId, 'status' => $value])->save();
            }
        }

        $this->artisan('teos:attendance-books', ['--check' => true])->expectsOutputToContain('Old days without a register: 2, in 1 classes.')->assertSuccessful();
        $this->assertSame(0, AttendanceBook::acrossSchools()->count(), '--check changes nothing.');

        $this->artisan('teos:attendance-books')->expectsOutputToContain('Made 1 Class registers and moved 2 days into them. Days still without a register: 0.')->assertSuccessful();
        $book = AttendanceBook::acrossSchools()->sole();
        $this->assertSame([$class->id, null], [$book->school_class_id, $book->learning_area_id]);
        $this->assertSame(0, AttendanceRegister::acrossSchools()->whereNull('attendance_book_id')->count());
        $this->assertSame('late', $this->marks($class, '2026-09-25')[$brian->id], 'Marks stay as they were.');

        // Running it again changes nothing; the class teacher sees the old days in the Class register.
        $this->artisan('teos:attendance-books')->expectsOutputToContain('Old days without a register: 0')->assertSuccessful();
        $this->assertSame(1, AttendanceBook::acrossSchools()->count());
        $this->switchTo($classTeacher);
        $grid = app(RegisterGrid::class)->build(Register::resolve($classTeacher, $class, null));
        $this->assertSame([1, 2], [$grid['day_totals']['2026-09-24'], $grid['day_totals']['2026-09-25']]);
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

    public function test_the_register_prints_on_a4_and_exports_the_same_four_weeks(): void
    {
        $this->signInAsTeacher();
        $class = $this->addClass();
        [, $brian] = $this->addLearners($class);
        $this->mark($class, [$brian->id => 'absent'])->assertOk();

        $this->get(route('attendance.print', $class))->assertOk()
            ->assertSee('class="teos-print"', false)
            ->assertSee('teos-book-paper', false)
            ->assertSee(__('attendance.book.title'))
            ->assertSee(__('attendance.print.pdf_help'))
            ->assertDontSee('teos-bottomnav', false)
            ->assertDontSee('data-teos-cell', false)
            ->assertSeeInOrder(['Brian Kiprop', 'A']);

        $csv = $this->get(route('attendance.export', $class))->assertOk()->streamedContent();
        $this->assertStringContainsString(__('attendance.print.total'), $csv);
        $this->assertMatchesRegularExpression('/0020,.?Brian Kiprop.?,(,)*A/', $csv);
    }

    // --- Today, reminders, learners -------------------------------------------------------------

    public function test_the_class_teacher_is_reminded_and_sees_it_on_today_until_the_class_register_is_marked(): void
    {
        $teacher = $this->signInAsTeacher();
        $class = $this->addClass();
        $this->addLearners($class);
        $area = $this->teach($class, $teacher);

        $this->get('/')->assertSee(__('today.register_not_marked', ['class' => 'Grade 7 East']));

        // A learning-area register marked today doesn't count as the daily roll.
        $this->mark($class, [], self::MONDAY, $area)->assertOk();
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
