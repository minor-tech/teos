<?php

// tests/Feature/Timetable/TimetableTest.php

namespace Tests\Feature\Timetable;

use App\Actions\Schools\RequestToJoinSchool;
use App\Enums\Role;
use App\Models\LearningArea;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\TimetableSlot;
use App\Models\User;
use App\Support\Timetable\MyTimetable;
use App\Support\Timetable\SchoolDay;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class TimetableTest extends TestCase
{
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
     * A made-up learning area (real curriculum only ever comes from the school's teachers).
     */
    private function area(string $name = 'Test Area', int $grade = 7): LearningArea
    {
        $area = new LearningArea;
        $area->forceFill(['school_id' => auth()->user()->school_id, 'grade' => $grade, 'name' => $name])->save();

        return $area;
    }

    private function teach(SchoolClass $class, LearningArea ...$areas): string
    {
        $this->postJson('/assignments', ['class_id' => $class->id, 'learning_area_ids' => array_map(fn ($area) => $area->id, $areas)])->assertOk();

        return MyTimetable::key($class->id, $areas[0]->id);
    }

    public function test_the_default_school_day_follows_the_agreed_times(): void
    {
        $periods = SchoolDay::periods(SchoolDay::settings(null));

        $this->assertSame([
            ['lesson', 1, '08:00', '08:40'], ['lesson', 2, '08:40', '09:20'], ['short', null, '09:20', '09:30'],
            ['lesson', 3, '09:30', '10:10'], ['lesson', 4, '10:10', '10:50'], ['long', null, '10:50', '11:20'],
            ['lesson', 5, '11:20', '12:00'], ['lesson', 6, '12:00', '12:40'], ['lunch', null, '12:40', '13:40'],
            ['lesson', 7, '13:40', '14:20'], ['lesson', 8, '14:20', '15:00'],
        ], array_map(fn ($period) => [$period['kind'], $period['lesson'], $period['starts'], $period['ends']], $periods));
        $this->assertSame([1, 2, 3, 4, 5], SchoolDay::settings(null)['days']);
    }

    public function test_a_teacher_sets_a_day_from_what_they_teach_and_copies_it(): void
    {
        $teacher = $this->signInAsTeacher();
        $this->get(route('timetable.edit'))->assertOk()->assertSee(__('timetable.no_assignments'));

        $class = $this->addClass();
        $maths = $this->teach($class, $this->area('Mathematics'), $this->area('English'));
        $english = MyTimetable::key($class->id, LearningArea::acrossSchools()->where('name', 'English')->value('id'));

        $this->get(route('timetable.edit', ['day' => 1]))->assertOk()->assertSee('Grade 7 East · Mathematics')->assertSee('Lesson 3 · 09:30–10:10');

        $this->putJson(route('timetable.days.update', 1), ['lessons' => [1 => $maths, 2 => '', 3 => $english, 99 => $maths]])
            ->assertOk()->assertJson(['message' => trans_choice('timetable.day_saved', 2, ['count' => 2, 'day' => 'Monday'])]);

        $this->assertSame([[1, 1], [1, 3]], TimetableSlot::acrossSchools()->orderBy('lesson')->get()->map(fn ($slot) => [$slot->day, $slot->lesson])->all());
        $this->assertSame($teacher->id, TimetableSlot::acrossSchools()->first()->teacher_id);

        // Saving again replaces the day.
        $this->putJson(route('timetable.days.update', 1), ['lessons' => [2 => $maths]])->assertOk();
        $this->assertSame([2], TimetableSlot::acrossSchools()->pluck('lesson')->all());

        $this->postJson(route('timetable.days.copy', 1), ['days' => [2, 3, 4, 5]])->assertOk()->assertJson(['redirect' => route('timetable.week')]);
        $this->assertSame(5, TimetableSlot::acrossSchools()->count());
        $this->postJson(route('timetable.days.copy', 1), ['days' => [7]])->assertStatus(422)->assertJsonValidationErrors('days');
        $this->postJson(route('timetable.days.copy', 1), ['days' => []])->assertStatus(422)->assertJsonValidationErrors('days');

        $this->get(route('timetable.week'))->assertOk()->assertSee('Mon')->assertSee('Mathematics');
    }

    public function test_only_the_teachers_own_assignments_and_school_days_can_be_used(): void
    {
        $school = School::factory()->create();
        $this->signInAsTeacher($school);
        $theirs = $this->teach($this->addClass(), $this->area());

        $this->switchTo($this->userWithRole(Role::Teacher, ['school_id' => $school->id]));
        $mine = $this->teach($this->addClass(['stream' => 'West']), $this->area('Other'));

        $this->putJson(route('timetable.days.update', 1), ['lessons' => [1 => $theirs]])->assertStatus(422)->assertJsonValidationErrors('lessons.1');
        $this->putJson(route('timetable.days.update', 1), ['lessons' => [1 => 'nonsense']])->assertStatus(422)->assertJsonValidationErrors('lessons.1');
        $this->putJson(route('timetable.days.update', 6), ['lessons' => [1 => $mine]])->assertStatus(422)->assertJsonValidationErrors('day');
        $this->assertSame(0, TimetableSlot::acrossSchools()->count());
    }

    public function test_today_shows_the_lesson_on_now_and_the_next_one(): void
    {
        $this->signInAsTeacher();
        $class = $this->addClass();
        $key = $this->teach($class, $this->area('Mathematics'));
        $this->putJson(route('timetable.days.update', 1), ['lessons' => [2 => $key, 4 => $key]])->assertOk();

        $this->travelTo(Carbon::parse('2026-09-28 08:50')); // a Monday, in lesson 2
        $today = MyTimetable::today(auth()->user());
        $this->assertSame([2, 4], [$today['current']['lesson'], $today['next']['lesson']]);
        $this->get(route('timetable.today'))->assertOk()->assertSee(__('timetable.now'))->assertSee(__('timetable.next'))->assertSee('Short break');

        $this->travelTo(Carbon::parse('2026-09-27 08:50')); // a Sunday
        $this->get(route('timetable.today'))->assertOk()->assertSee(__('timetable.no_school_today'))->assertSee(__('timetable.next_school_day', ['day' => 'Monday']));
    }

    public function test_deleting_a_class_removes_its_lessons(): void
    {
        $this->signInAsTeacher();
        $class = $this->addClass();
        $this->putJson(route('timetable.days.update', 1), ['lessons' => [1 => $this->teach($class, $this->area())]])->assertOk();

        $this->deleteJson(route('classes.destroy', $class))->assertOk();
        $this->assertSame(0, TimetableSlot::acrossSchools()->count());
    }

    // --- The school day ------------------------------------------------------------------------

    public function test_a_teacher_mode_teacher_sets_the_school_day_for_everyone(): void
    {
        $school = School::factory()->create();
        $this->signInAsTeacher($school);

        $this->get(route('school-day.edit'))->assertOk()->assertSee(__('timetable.school_day.save'))->assertSee(__('timetable.school_day.defaults'));

        $input = [
            'start' => '07:30', 'lesson_minutes' => 35, 'lessons' => 9, 'days' => [1, 2, 3, 4, 5, 6],
            'breaks' => ['short' => ['after' => 3, 'minutes' => 15], 'long' => ['after' => 0, 'minutes' => 0], 'lunch' => ['after' => 6, 'minutes' => 45]],
        ];
        $this->putJson(route('school-day.update'), $input)->assertOk();

        $settings = SchoolDay::settings($school->fresh());
        $this->assertSame(['07:30', 35, 9, [1, 2, 3, 4, 5, 6]], [$settings['start'], $settings['lesson_minutes'], $settings['lessons'], $settings['days']]);
        $this->assertSame(['07:30', '08:05'], array_values(SchoolDay::lessonTimes($settings)[1]));
        $this->assertSame(['09:30', '10:05'], array_values(SchoolDay::lessonTimes($settings)[4]), 'After three lessons and a 15-minute break.');

        // A colleague at the same school sees the same times.
        $this->switchTo($this->userWithRole(Role::Teacher, ['school_id' => $school->id]));
        $this->get(route('school-day.edit'))->assertOk()->assertSee('07:30–08:05');

        $this->putJson(route('school-day.update'), [...$input, 'days' => []])->assertStatus(422)->assertJsonValidationErrors('days');
        $this->putJson(route('school-day.update'), [...$input, 'lessons' => 12, 'lesson_minutes' => 90])->assertStatus(422)->assertJsonValidationErrors('lessons');
        $this->putJson(route('school-day.update'), [...$input, 'start' => '25:00'])->assertStatus(422)->assertJsonValidationErrors('start');
    }

    public function test_in_a_claimed_school_only_the_school_admin_changes_the_school_day(): void
    {
        $school = School::factory()->claimed()->create();
        $input = [
            'start' => '08:00', 'lesson_minutes' => 40, 'lessons' => 8, 'days' => [1, 2, 3, 4, 5],
            'breaks' => ['short' => ['after' => 2, 'minutes' => 10], 'long' => ['after' => 4, 'minutes' => 30], 'lunch' => ['after' => 6, 'minutes' => 60]],
        ];

        $this->signInAsSchoolAdmin($school);
        $this->putJson(route('school-day.update'), $input)->assertOk();

        $this->switchTo($this->userWithRole(Role::Teacher, ['school_id' => $school->id]));
        $this->get(route('school-day.edit'))->assertOk()->assertDontSee(__('timetable.school_day.save'))->assertSee(__('timetable.school_day.intro_view'));
        $this->putJson(route('school-day.update'), $input)->assertForbidden();

        $unconfirmed = $this->userWithRole(Role::Teacher, ['school_id' => School::factory()->claimed()->create()->id]);
        app(RequestToJoinSchool::class)->handle($unconfirmed, School::factory()->claimed()->create());
        $this->switchTo($unconfirmed);
        $this->putJson(route('school-day.update'), $input)->assertForbidden();
    }

    public function test_the_super_admin_has_no_timetable(): void
    {
        $this->signInAsSuperAdmin();

        $this->get(route('timetable.today'))->assertForbidden();
        $this->get(route('school-day.edit'))->assertForbidden();
    }
}
