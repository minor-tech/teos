<?php

// tests/Feature/Planner/PlannerTest.php

namespace Tests\Feature\Planner;

use App\Enums\Role;
use App\Enums\TaskRepeat;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Task;
use App\Models\User;
use App\Services\Reminders\ReminderEngine;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class PlannerTest extends TestCase
{
    private function switchTo(User $user): User
    {
        $this->app['auth']->forgetGuards();
        $this->flushSession();

        return $this->signIn($user->fresh());
    }

    private function add(array $input): Task
    {
        $this->postJson(route('planner.tasks.store'), $input)->assertOk();

        return Task::acrossSchools()->latest('id')->firstOrFail();
    }

    public function test_a_task_needs_only_a_title_and_is_due_today(): void
    {
        $this->travelTo(Carbon::parse('2026-09-28 10:00'));
        $teacher = $this->signInAsTeacher();

        $this->get(route('planner.index'))->assertOk()->assertSee(__('planner.empty'));
        $this->postJson(route('planner.tasks.store'), ['title' => ''])->assertStatus(422)->assertJsonValidationErrors(['title' => __('planner.title_required')]);

        $task = $this->add(['title' => 'Mark Grade 7 books']);
        $this->assertSame(['2026-09-28', null, TaskRepeat::None, $teacher->id], [$task->due_on->toDateString(), $task->due_time, $task->repeat, $task->user_id]);

        $this->get(route('planner.index'))->assertOk()->assertSee('Mark Grade 7 books')->assertSee(__('planner.groups.today'));
    }

    public function test_tasks_are_grouped_by_when_they_are_due(): void
    {
        $this->travelTo(Carbon::parse('2026-09-28 10:00'));
        $this->signInAsTeacher();
        $this->add(['title' => 'Late one', 'due_on' => '2026-09-25']);
        $this->add(['title' => 'This morning', 'due_on' => '2026-09-28', 'due_time' => '08:00']);
        $this->add(['title' => 'Tomorrow one', 'due_on' => '2026-09-29']);
        $this->add(['title' => 'Next week one', 'due_on' => '2026-10-05', 'due_time' => '14:00']);

        $this->get(route('planner.index'))->assertOk()->assertSeeInOrder([
            __('planner.groups.overdue'), 'Late one', 'This morning',
            __('planner.groups.tomorrow'), 'Tomorrow one',
            'Monday 5 Oct', 'Next week one',
        ]);
    }

    public function test_ticking_a_repeating_task_makes_the_next_one_and_unticking_takes_it_back(): void
    {
        $this->signInAsTeacher();
        $task = $this->add(['title' => 'Duty roster', 'due_on' => '2026-10-02', 'repeat' => 'weekdays']); // a Friday

        $this->postJson(route('planner.tasks.toggle', $task))->assertOk()->assertJson(['redirect' => route('planner.index')]);
        $this->assertTrue($task->fresh()->isDone());
        $next = Task::acrossSchools()->where('previous_id', $task->id)->sole();
        $this->assertSame(['2026-10-05', 'Duty roster', null], [$next->due_on->toDateString(), $next->title, $next->done_at]);

        $this->postJson(route('planner.tasks.toggle', $task))->assertOk();
        $this->assertFalse($task->fresh()->isDone());
        $this->assertSame(1, Task::acrossSchools()->count(), 'The untouched next one is taken back.');

        $once = $this->add(['title' => 'Once', 'due_on' => '2026-10-02']);
        $this->postJson(route('planner.tasks.toggle', $once))->assertOk();
        $this->assertSame(0, Task::acrossSchools()->where('previous_id', $once->id)->count());
    }

    public function test_a_task_is_changed_linked_to_a_class_and_deleted(): void
    {
        $this->signInAsTeacher();
        $this->postJson('/classes', ['grade' => 8, 'stream' => 'Blue', 'year' => 2026])->assertOk();
        $class = SchoolClass::acrossSchools()->sole();
        $task = $this->add(['title' => 'Old title']);

        $this->get(route('planner.tasks.edit', $task))->assertOk()->assertSee('Grade 8 Blue, 2026');
        $this->putJson(route('planner.tasks.update', $task), [
            'title' => 'New title', 'due_on' => '2026-10-01', 'due_time' => '14:30', 'school_class_id' => $class->id, 'repeat' => 'weekly', 'note' => 'Room 4',
        ])->assertOk();

        $task->refresh();
        $this->assertSame(['New title', '14:30', $class->id, TaskRepeat::Weekly, 'Room 4'], [$task->title, $task->time(), $task->school_class_id, $task->repeat, $task->note]);

        $this->deleteJson(route('planner.tasks.destroy', $task))->assertOk();
        $this->assertSame(0, Task::acrossSchools()->count());
    }

    public function test_tasks_are_private_and_a_colleagues_class_cannot_be_used(): void
    {
        $school = School::factory()->create();
        $this->signInAsTeacher($school);
        $this->postJson('/classes', ['grade' => 7, 'stream' => 'East', 'year' => 2026])->assertOk();
        $theirClass = SchoolClass::acrossSchools()->sole();
        $theirTask = $this->add(['title' => 'Private thing']);

        $this->switchTo($this->userWithRole(Role::Teacher, ['school_id' => $school->id]));
        $this->get(route('planner.index'))->assertOk()->assertDontSee('Private thing');
        $this->get(route('planner.tasks.edit', $theirTask))->assertNotFound();
        $this->postJson(route('planner.tasks.toggle', $theirTask))->assertNotFound();
        $this->deleteJson(route('planner.tasks.destroy', $theirTask))->assertNotFound();
        $this->postJson(route('planner.tasks.store'), ['title' => 'Mine', 'school_class_id' => $theirClass->id])->assertStatus(422)->assertJsonValidationErrors('school_class_id');

        $this->postJson(route('planner.tasks.store'), ['title' => 'Mine', 'user_id' => 1, 'school_id' => 999])->assertOk();
        $mine = Task::acrossSchools()->latest('id')->first();
        $this->assertSame([auth()->id(), $school->id], [$mine->user_id, $mine->school_id]);
    }

    public function test_the_week_shows_lessons_beside_tasks(): void
    {
        $this->travelTo(Carbon::parse('2026-09-30 10:00')); // Wednesday
        $this->signInAsTeacher();
        $this->add(['title' => 'Staff meeting', 'due_on' => '2026-10-01', 'due_time' => '15:30']);
        $other = $this->add(['title' => 'Other week', 'due_on' => '2026-10-08']);

        $this->get(route('planner.week'))->assertOk()
            ->assertSee(__('planner.week_of', ['date' => '28 Sep']))
            ->assertSeeInOrder(['Wednesday 30 Sep', 'Thursday 1 Oct', 'Staff meeting'])
            ->assertDontSee('data-teos-task="'.$other->id.'"', false);

        $this->get(route('planner.week', ['week' => '2026-10-08']))->assertOk()->assertSee('data-teos-task="'.$other->id.'"', false);
        $this->get(route('planner.week', ['week' => 'rubbish']))->assertOk();
    }

    public function test_due_tasks_are_reminded_and_show_on_today(): void
    {
        $this->travelTo(Carbon::parse('2026-09-28 06:00'));
        $teacher = $this->signInAsTeacher();
        $this->add(['title' => 'Hand in forms', 'due_time' => '11:00']);
        $this->add(['title' => 'Buy chalk']);
        $this->add(['title' => 'Old', 'due_on' => '2026-09-25']);

        $this->get('/')->assertSee(trans_choice('today.tasks_due', 3, ['count' => 3]));

        $engine = app(ReminderEngine::class);
        $this->assertSame(1, $engine->run(Carbon::parse('2026-09-28 07:00')));
        $this->assertSame(1, $engine->run(Carbon::parse('2026-09-28 11:02')));
        $this->assertSame(0, $engine->run(Carbon::parse('2026-09-28 11:03')));

        $this->assertSame(
            [__('reminders.task_due_today', ['title' => 'Buy chalk']), __('reminders.task_due_at', ['title' => 'Hand in forms', 'time' => '11:00'])],
            DatabaseNotification::query()->where('notifiable_id', $teacher->id)->orderBy('created_at')->pluck('data')->map(fn ($data) => $data['title'])->all(),
        );
    }
}
