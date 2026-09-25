<?php

// tests/Feature/Learners/LearnersTest.php

namespace Tests\Feature\Learners;

use App\Actions\Admin\MergeSchools;
use App\Actions\Admin\PreviewSchoolMerge;
use App\Actions\Schools\RequestToJoinSchool;
use App\Enums\LearnerStatus;
use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\Learner;
use App\Models\LearnerClass;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Testing\TestResponse;
use Illuminate\Validation\ValidationException;
use Tests\Support\CreatesPendingSignups;
use Tests\TestCase;

class LearnersTest extends TestCase
{
    use CreatesPendingSignups;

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

    private function add(SchoolClass $class, array $input = []): TestResponse
    {
        return $this->postJson('/learners', [
            'class_id' => $class->id,
            'admission_number' => '0457',
            'first_name' => 'Amani',
            'middle_name' => '',
            'last_name' => 'Otieno',
            'gender' => 'female',
            ...$input,
        ]);
    }

    private function learners(): Collection
    {
        return Learner::acrossSchools()->with('currentClass')->orderBy('id')->get();
    }

    // --- Own learners (teacher mode, workspaces, unconfirmed) -------------------------------

    public function test_a_teacher_adds_a_learner_to_their_class(): void
    {
        $teacher = $this->signInAsTeacher();
        $class = $this->addClass();

        $this->get(route('learners.create', ['class' => $class->id]))->assertOk()->assertSee('Grade 7 East, 2026');
        $this->add($class)->assertOk()->assertJson(['redirect' => route('learners.index', ['class' => $class->id])]);

        $learner = $this->learners()->sole();
        $this->assertSame('0457', $learner->admission_number);
        $this->assertNull($learner->middle_name);
        $this->assertSame(LearnerStatus::Active, $learner->status);
        $this->assertSame($teacher->id, $learner->owner_id);
        $this->assertSame($class->id, $learner->currentClass->school_class_id);
        $this->assertSame(2026, $learner->currentClass->year);
        $this->assertSame(1, AuditLog::query()->where('action', 'learner.created')->count());

        $this->get('/learners')->assertOk()->assertSee('Amani Otieno')->assertSee('Adm. 0457');
        $this->get('/classes')->assertSee('1 learner');
    }

    public function test_the_list_asks_for_a_class_first(): void
    {
        $this->signInAsTeacher();

        $this->get('/learners')->assertOk()->assertSee(__('learners.needs_class'))->assertSee(route('classes.create'));
    }

    public function test_required_fields_and_values_are_checked(): void
    {
        $this->signInAsTeacher();
        $class = $this->addClass();

        $this->add($class, ['admission_number' => '', 'first_name' => '', 'last_name' => '', 'gender' => 'other', 'class_id' => ''])
            ->assertJsonValidationErrors(['admission_number', 'first_name', 'last_name', 'gender', 'class_id']);
        $this->assertSame(0, Learner::acrossSchools()->count());
    }

    public function test_admission_numbers_are_unique_per_teacher_in_teacher_mode(): void
    {
        $school = School::factory()->create();
        $this->signInAsTeacher($school);
        $class = $this->addClass();
        $this->add($class)->assertOk();

        $this->add($class, ['admission_number' => ' 0457 ', 'first_name' => 'Baraka'])
            ->assertJsonValidationErrors(['admission_number' => __('learners.duplicate')]);

        // A colleague can have the same learner in their own class.
        $this->switchTo($this->userWithRole(Role::Teacher, ['school_id' => $school->id]));
        $this->add($this->addClass())->assertOk();
        $this->assertSame(2, Learner::acrossSchools()->count());
    }

    public function test_a_teacher_cannot_use_a_colleagues_class_or_see_their_learners(): void
    {
        $school = School::factory()->create();
        $this->signInAsTeacher($school);
        $class = $this->addClass();
        $this->add($class)->assertOk();
        $learner = $this->learners()->sole();

        $this->switchTo($this->userWithRole(Role::Teacher, ['school_id' => $school->id]));

        $this->add($class, ['admission_number' => '9'])->assertJsonValidationErrors(['class_id' => __('learners.class_invalid')]);
        $this->get('/learners')->assertDontSee('Amani Otieno');
        $this->get(route('learners.edit', $learner))->assertNotFound();
        $this->deleteJson(route('learners.destroy', $learner))->assertNotFound();
    }

    public function test_editing_changes_status_and_this_years_class(): void
    {
        $this->signInAsTeacher();
        $east = $this->addClass();
        $west = $this->addClass(['stream' => 'West']);
        $this->add($east)->assertOk();
        $learner = $this->learners()->sole();

        $this->get(route('learners.edit', $learner))->assertOk()->assertSee('name="status"', false);
        $this->putJson(route('learners.update', $learner), [
            'class_id' => $west->id, 'admission_number' => '0457', 'first_name' => 'Amani', 'last_name' => 'Otieno',
            'gender' => 'female', 'status' => 'transferred',
        ])->assertOk();

        $learner = $learner->fresh();
        $this->assertSame(LearnerStatus::Transferred, $learner->status);
        $this->assertSame([$west->id], LearnerClass::query()->where('learner_id', $learner->id)->pluck('school_class_id')->all());
        $this->get('/learners')->assertSee(__('learners.status.transferred'));
    }

    public function test_a_new_year_adds_a_history_row(): void
    {
        $this->signInAsTeacher();
        $grade7 = $this->addClass();
        $grade8 = $this->addClass(['grade' => 8, 'year' => 2027]);
        $this->add($grade7)->assertOk();
        $learner = $this->learners()->sole();

        $this->putJson(route('learners.update', $learner), [
            'class_id' => $grade8->id, 'admission_number' => '0457', 'first_name' => 'Amani', 'last_name' => 'Otieno', 'gender' => 'female',
        ])->assertOk();

        $this->assertSame([2026 => $grade7->id, 2027 => $grade8->id], LearnerClass::query()->orderBy('year')->pluck('school_class_id', 'year')->all());
        $this->assertSame($grade8->id, $learner->fresh()->currentClass->school_class_id);
    }

    public function test_filtering_by_class_and_searching(): void
    {
        $this->signInAsTeacher();
        $east = $this->addClass();
        $west = $this->addClass(['stream' => 'West']);
        $this->add($east)->assertOk();
        $this->add($west, ['admission_number' => '0999', 'first_name' => 'Baraka', 'last_name' => 'Kiprono', 'gender' => 'male'])->assertOk();
        $this->get('/learners'); // shows (and clears) the "saved" flash, which names the learner

        $this->get(route('learners.index', ['class' => $east->id]))->assertSee('Amani Otieno')->assertDontSee('Baraka Kiprono');
        $this->get(route('learners.index', ['q' => 'kip']))->assertSee('Baraka Kiprono')->assertDontSee('Amani Otieno');
        $this->get(route('learners.index', ['q' => '045']))->assertSee('Amani Otieno')->assertDontSee('Baraka Kiprono');
        $this->get(route('learners.index', ['q' => 'zzz']))->assertSee(__('learners.no_match'));
    }

    public function test_the_list_is_paginated(): void
    {
        $this->signInAsTeacher();
        $class = $this->addClass();

        foreach (range(1, 26) as $number) {
            $this->add($class, ['admission_number' => (string) $number, 'last_name' => sprintf('Name%02d', $number)])->assertOk();
        }

        $this->get('/learners'); // shows (and clears) the "saved" flash
        $this->get('/learners')->assertSee('Name25')->assertDontSee('Name26');
        $this->get('/learners?page=2')->assertSee('Name26');
    }

    public function test_deleting_a_learner_and_a_class_with_learners(): void
    {
        $this->signInAsTeacher();
        $class = $this->addClass();
        $this->add($class)->assertOk();
        $learner = $this->learners()->sole();

        $this->deleteJson(route('classes.destroy', $class))->assertJsonValidationErrors(['class' => __('classes.has_learners')]);

        $this->deleteJson(route('learners.destroy', $learner))->assertOk();
        $this->assertSame(0, Learner::acrossSchools()->count());
        $this->assertSame(0, LearnerClass::query()->count());
        $this->assertSame(1, AuditLog::query()->where('action', 'learner.deleted')->count());

        $this->deleteJson(route('classes.destroy', $class))->assertOk();
    }

    // --- Claimed schools --------------------------------------------------------------------

    public function test_the_school_admin_manages_learners_and_numbers_are_unique_per_school(): void
    {
        $school = School::factory()->claimed()->create();
        $this->signInAsSchoolAdmin($school);
        $east = $this->addClass();
        $west = $this->addClass(['stream' => 'West']);

        $this->add($east)->assertOk();
        $this->add($west, ['admission_number' => '0457'])->assertJsonValidationErrors('admission_number');
        $this->add($west, ['admission_number' => '0458'])->assertOk();
    }

    public function test_confirmed_teachers_see_school_learners_but_cannot_change_them(): void
    {
        $school = School::factory()->claimed()->create();
        $this->signInAsSchoolAdmin($school);
        $class = $this->addClass();
        $this->add($class)->assertOk();
        $learner = $this->learners()->sole();

        $this->switchTo($this->userWithRole(Role::Teacher, ['school_id' => $school->id]));

        $this->get('/learners')->assertOk()->assertSee('Amani Otieno')->assertDontSee(route('learners.create'));
        $this->add($class, ['admission_number' => '1'])->assertForbidden();
        $this->deleteJson(route('learners.destroy', $learner))->assertForbidden();
    }

    public function test_an_unconfirmed_teacher_keeps_their_own_learners(): void
    {
        $school = School::factory()->claimed()->create();
        $this->signInAsSchoolAdmin($school);
        $this->add($this->addClass())->assertOk();

        $teacher = $this->userWithRole(Role::Teacher, ['school_id' => $school->id]);
        app(RequestToJoinSchool::class)->handle($teacher, $school);
        $this->switchTo($teacher);

        $this->get('/learners')->assertDontSee('Amani Otieno');
        $this->add($this->addClass(['stream' => 'Blue']))->assertOk();
        $this->assertSame($teacher->id, $this->learners()->last()->owner_id);
    }

    public function test_another_schools_learner_answers_404_and_the_super_admin_has_no_page(): void
    {
        $this->signInAsTeacher();
        $this->add($this->addClass())->assertOk();
        $learner = $this->learners()->sole();

        $this->switchTo($this->userWithRole(Role::SchoolAdmin, ['school_id' => School::factory()->claimed()->create()->id]));
        $this->get(route('learners.edit', $learner))->assertNotFound();

        $this->switchTo($this->userWithRole(Role::SuperAdmin));
        $this->get('/learners')->assertForbidden();
    }

    public function test_a_request_cannot_set_the_school_or_owner(): void
    {
        $teacher = $this->signInAsTeacher();
        $other = School::factory()->create();

        $this->add($this->addClass(), ['school_id' => $other->id, 'owner_id' => 999])->assertOk();

        $learner = $this->learners()->sole();
        $this->assertSame($teacher->school_id, $learner->school_id);
        $this->assertSame($teacher->id, $learner->owner_id);
    }

    // --- Moving and merging -----------------------------------------------------------------

    public function test_joining_your_school_takes_your_learners_and_their_history(): void
    {
        $this->syncPermissions();
        $this->pendingSignupInSession();
        $this->postJson('/signup/school/own', ['county' => 'Nakuru'])->assertOk();
        $this->add($this->addClass())->assertOk();
        $real = School::factory()->create(['county' => 'Nakuru']);

        $this->postJson('/school/join', ['school_id' => $real->id])->assertOk();

        $learner = $this->learners()->sole();
        $this->assertSame($real->id, $learner->school_id);
        $this->assertSame($real->id, SchoolClass::acrossSchools()->findOrFail($learner->currentClass->school_class_id)->school_id);
        $this->get('/learners')->assertSee('Amani Otieno');
    }

    public function test_merging_moves_learners_but_refuses_clashing_admission_numbers_at_a_claimed_school(): void
    {
        $keep = School::factory()->claimed()->create();
        $duplicate = School::factory()->create();

        $this->signInAsSchoolAdmin($keep);
        $this->add($this->addClass())->assertOk();
        $this->switchTo($this->userWithRole(Role::Teacher, ['school_id' => $duplicate->id]));
        $this->add($this->addClass())->assertOk();

        $superAdmin = $this->userWithRole(Role::SuperAdmin);
        $this->assertSame([__('admin.merge.admission_clash', ['numbers' => '0457'])], PreviewSchoolMerge::blockers($duplicate, $keep));

        try {
            app(MergeSchools::class)->handle($superAdmin, $duplicate, $keep, 'Duplicate');
            $this->fail('The merge should have been refused.');
        } catch (ValidationException) {
            $this->assertSame(1, Learner::acrossSchools()->where('school_id', $duplicate->id)->count());
        }

        $this->putJson(route('learners.update', $this->learners()->last()), [
            'class_id' => SchoolClass::acrossSchools()->latest('id')->value('id'), 'admission_number' => '0460',
            'first_name' => 'Amani', 'last_name' => 'Otieno', 'gender' => 'female',
        ])->assertOk();

        app(MergeSchools::class)->handle($superAdmin, $duplicate, $keep, 'Duplicate');
        $this->assertSame(2, Learner::acrossSchools()->where('school_id', $keep->id)->count());
    }

    public function test_teacher_mode_merges_allow_the_same_numbers(): void
    {
        $keep = School::factory()->create();
        $duplicate = School::factory()->create();

        $this->signIn($this->userWithRole(Role::Teacher, ['school_id' => $keep->id]));
        $this->add($this->addClass())->assertOk();
        $this->switchTo($this->userWithRole(Role::Teacher, ['school_id' => $duplicate->id]));
        $this->add($this->addClass())->assertOk();

        $this->assertSame([], PreviewSchoolMerge::blockers($duplicate, $keep));
        app(MergeSchools::class)->handle($this->userWithRole(Role::SuperAdmin), $duplicate, $keep, 'Duplicate');
        $this->assertSame(2, Learner::acrossSchools()->where('school_id', $keep->id)->count());
    }
}
