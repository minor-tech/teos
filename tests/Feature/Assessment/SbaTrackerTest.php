<?php

// tests/Feature/Assessment/SbaTrackerTest.php

namespace Tests\Feature\Assessment;

use App\Enums\Role;
use App\Models\Assessment;
use App\Models\KnecUpload;
use App\Models\Learner;
use App\Models\LearningArea;
use App\Models\SbaDeadline;
use App\Models\SchoolClass;
use App\Models\Strand;
use App\Models\SubStrand;
use App\Models\User;
use App\Services\Reminders\ReminderEngine;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class SbaTrackerTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2026-09-28 10:00'));
    }

    private function switchTo(User $user): User
    {
        $this->app['auth']->forgetGuards();
        $this->flushSession();

        return $this->signIn($user->fresh());
    }

    /**
     * A Grade 7 class with three learners and a made-up learning area with one sub-strand, taught by the signed-in teacher.
     *
     * @return array{SchoolClass, LearningArea, list<Learner>, SubStrand}
     */
    private function setUpClass(): array
    {
        $teacher = auth()->user();
        $this->postJson('/classes', ['grade' => 7, 'stream' => 'East', 'year' => 2026])->assertOk();
        $class = SchoolClass::acrossSchools()->latest('id')->firstOrFail();

        $area = (new LearningArea)->forceFill(['school_id' => $teacher->school_id, 'grade' => 7, 'name' => 'Test Area', 'created_by' => $teacher->id]);
        $area->save();
        $strand = (new Strand)->forceFill(['learning_area_id' => $area->id, 'number' => '1.0', 'name' => 'Test strand', 'created_by' => $teacher->id]);
        $strand->save();
        $sub = (new SubStrand)->forceFill(['strand_id' => $strand->id, 'number' => '1.1', 'name' => 'Test sub', 'created_by' => $teacher->id]);
        $sub->save();

        $learners = [];
        foreach ([['0001', 'Amani', 'Otieno'], ['0002', 'Brian', 'Kiprop'], ['0003', 'Chebet', 'Wanjiru']] as [$adm, $first, $last]) {
            $this->postJson('/learners', ['class_id' => $class->id, 'admission_number' => $adm, 'first_name' => $first, 'last_name' => $last, 'gender' => 'female'])->assertOk();
            $learners[] = Learner::acrossSchools()->latest('id')->firstOrFail();
        }

        $this->postJson('/assignments', ['class_id' => $class->id, 'learning_area_ids' => [$area->id]])->assertOk();

        return [$class, $area, $learners, $sub];
    }

    private function deadline(array $input = []): SbaDeadline
    {
        $deadline = (new SbaDeadline)->forceFill(['title' => 'SAMPLE SBA upload', 'grade' => 7, 'learning_area' => 'test area', 'due_on' => '2026-10-10', 'required_assessments' => 2, ...$input]);
        $deadline->save();

        return $deadline;
    }

    private function sba(SchoolClass $class, LearningArea $area, array $input = []): Assessment
    {
        $this->postJson(route('assessments.store'), [
            'subject' => $class->id.'-'.$area->id, 'name' => 'SBA 1', 'type' => 'sba', 'assessed_on' => '2026-09-28', 'scoring' => 'marks', 'out_of' => 20, ...$input,
        ])->assertOk();

        return Assessment::acrossSchools()->latest('id')->firstOrFail();
    }

    public function test_only_the_super_admin_publishes_deadlines(): void
    {
        $this->signInAsTeacher();
        $this->get(route('admin.sba-deadlines.index'))->assertForbidden();
        $this->postJson(route('admin.sba-deadlines.store'), ['title' => 'X', 'due_on' => '2026-10-10', 'required_assessments' => 1])->assertForbidden();

        $this->switchTo($this->signInAsSchoolAdmin());
        $this->get(route('admin.sba-deadlines.create'))->assertForbidden();

        $this->switchTo($this->signInAsSuperAdmin());
        $this->get(route('admin.home'))->assertSee(__('sba.admin.link'));
        $this->get(route('admin.sba-deadlines.create'))->assertOk()->assertSee(__('sba.admin.source_note'));
        $this->postJson(route('admin.sba-deadlines.store'), ['title' => 'Term 3 SBA', 'due_on' => '2026-10-10', 'required_assessments' => 0])
            ->assertStatus(422)->assertJsonValidationErrors('required_assessments');
        $this->postJson(route('admin.sba-deadlines.store'), ['title' => 'Term 3 SBA', 'grade' => '8', 'learning_area' => ' Mathematics ', 'due_on' => '2026-10-10', 'required_assessments' => 2, 'school_id' => 5])
            ->assertOk()->assertJson(['redirect' => route('admin.sba-deadlines.index')]);

        $deadline = SbaDeadline::query()->sole();
        $this->assertSame([8, 'Mathematics', 2], [$deadline->grade, $deadline->learning_area, $deadline->required_assessments]);
        $this->assertTrue($deadline->appliesTo(8, 'mathematics'));
        $this->assertFalse($deadline->appliesTo(7, 'Mathematics'));

        $this->get(route('admin.sba-deadlines.index'))->assertOk()->assertSee('Term 3 SBA');
        $this->putJson(route('admin.sba-deadlines.update', $deadline), ['title' => 'Term 3 SBA', 'due_on' => '2026-10-12', 'required_assessments' => 1])->assertOk();
        $this->assertSame([null, null, '2026-10-12'], [$deadline->fresh()->grade, $deadline->fresh()->learning_area, $deadline->fresh()->due_on->toDateString()]);
        $this->deleteJson(route('admin.sba-deadlines.destroy', $deadline))->assertOk();
        $this->assertSame(0, SbaDeadline::query()->count());
    }

    public function test_the_tracker_shows_what_is_missing_until_everyone_has_every_score(): void
    {
        $this->signInAsTeacher();
        [$class, $area, [$amani, $brian, $chebet], $sub] = $this->setUpClass();
        $this->deadline();

        $this->get(route('assessments.index'))->assertSee(route('sba.index'));
        $this->get(route('sba.index'))->assertOk()
            ->assertSee('Grade 7 East · Test Area')
            ->assertSee(trans_choice('sba.more_needed', 2, ['count' => 2]));

        // One SBA with marks: Chebet absent. Still one more SBA to give, so all three are counted.
        $first = $this->sba($class, $area);
        $this->putJson(route('assessments.marks.update', $first), ['marks' => [$amani->id => '15', $brian->id => '12'], 'absent' => [$chebet->id]])->assertOk();
        // A CAT is not SBA and doesn't count.
        $this->sba($class, $area, ['name' => 'CAT', 'type' => 'cat']);

        $this->get(route('sba.index'))->assertSee(trans_choice('sba.more_needed', 1, ['count' => 1]))->assertSee(trans_choice('sba.missing_badge', 3, ['count' => 3]));
        $this->get(route('sba.show', [$class, $area]))->assertOk()
            ->assertSee('SAMPLE SBA upload')
            ->assertSee('Chebet Wanjiru')
            ->assertDontSee('Amani Otieno')
            ->assertSee(__('sba.missing_in', ['names' => 'SBA 1']));

        // A second SBA, rubric: a level for Amani and Brian. Then Chebet's catch-up mark.
        $second = $this->sba($class, $area, ['name' => 'SBA 2', 'scoring' => 'rubric', 'out_of' => null, 'sub_strand_ids' => [$sub->id]]);
        $this->putJson(route('assessments.levels.update', $second), ['sub_strand_id' => $sub->id, 'levels' => [$amani->id => 'ME', $brian->id => 'AE']])->assertOk();
        $this->get(route('sba.index'))->assertSee(trans_choice('sba.missing_badge', 1, ['count' => 1]))->assertDontSee(trans_choice('sba.more_needed', 1, ['count' => 1]));
        $this->get(route('sba.show', [$class, $area]))->assertSee(__('sba.missing_in', ['names' => 'SBA 1, SBA 2']));

        $this->putJson(route('assessments.marks.update', $first), ['marks' => [$amani->id => '15', $brian->id => '12', $chebet->id => '9']])->assertOk();
        $this->putJson(route('assessments.levels.update', $second), ['sub_strand_id' => $sub->id, 'levels' => [$amani->id => 'ME', $brian->id => 'AE', $chebet->id => 'BE']])->assertOk();
        $this->get(route('sba.index'))->assertSee(__('sba.all_in'));
        $this->get(route('sba.show', [$class, $area]))->assertSee(__('sba.none_missing'));
    }

    public function test_a_deadline_for_another_grade_or_area_does_not_apply(): void
    {
        $this->signInAsTeacher();
        [$class, $area] = $this->setUpClass();
        $this->deadline(['grade' => 8]);
        $this->deadline(['learning_area' => 'Mathematics']);

        $this->get(route('sba.index'))->assertSee(__('sba.no_deadline'))->assertDontSee('SAMPLE SBA upload');
        $this->get(route('sba.show', [$class, $area]))->assertSee(__('sba.no_deadline_long'));
    }

    public function test_only_the_teacher_of_the_class_sees_its_sba_detail(): void
    {
        $teacher = $this->signInAsTeacher();
        [$class, $area] = $this->setUpClass();

        $colleague = $this->userWithRole(Role::Teacher, ['school_id' => $teacher->school_id]);
        $this->switchTo($colleague);
        // In teacher mode a colleague can't even see the class.
        $this->get(route('sba.show', [$class, $area]))->assertNotFound();
        $this->get(route('sba.index'))->assertOk()->assertDontSee('Grade 7 East · Test Area');

        $this->switchTo($this->signInAsTeacher());
        $this->get(route('sba.show', [$class, $area]))->assertNotFound();
    }

    public function test_teachers_are_reminded_a_week_and_two_days_before_and_see_it_on_today(): void
    {
        $teacher = $this->signInAsTeacher();
        [$class, $area] = $this->setUpClass();
        $this->deadline(['required_assessments' => 1, 'due_on' => '2026-10-14']);

        // More than two weeks ahead: nothing on Today yet.
        $this->get('/')->assertDontSee(trans_choice('today.sba_missing', 1, ['count' => 1, 'date' => '14 Oct']));

        $engine = app(ReminderEngine::class);
        $this->assertSame(0, $engine->run(Carbon::parse('2026-10-06 07:00')));
        $this->assertSame(1, $engine->run(Carbon::parse('2026-10-07 07:00')));
        $this->assertSame(0, $engine->run(Carbon::parse('2026-10-07 07:01')));
        $this->assertSame(1, $engine->run(Carbon::parse('2026-10-12 07:00')));

        $this->assertSame(
            trans_choice('sba.reminder', 3, ['count' => 3, 'subject' => 'Grade 7 East Test Area', 'date' => '14 Oct']),
            DatabaseNotification::query()->where('notifiable_id', $teacher->id)->latest()->first()->data['title'],
        );

        $this->travelTo(Carbon::parse('2026-10-07 09:00'));
        $this->get('/')->assertSee(trans_choice('today.sba_missing', 1, ['count' => 1, 'date' => '14 Oct']));

        // Everyone scored: no more reminders, nothing on Today.
        $sba = $this->sba($class, $area);
        $learners = Learner::acrossSchools()->pluck('id');
        $this->putJson(route('assessments.marks.update', $sba), ['marks' => $learners->mapWithKeys(fn ($id) => [$id => '10'])->all()])->assertOk();
        $this->get('/')->assertDontSee(trans_choice('today.sba_missing', 1, ['count' => 1, 'date' => '14 Oct']));
    }

    public function test_the_keying_sheet_and_csv_list_every_sba_score_by_admission_number(): void
    {
        $this->signInAsTeacher();
        [$class, $area, [$amani, $brian, $chebet], $sub] = $this->setUpClass();
        $this->deadline();

        $first = $this->sba($class, $area);
        $this->putJson(route('assessments.marks.update', $first), ['marks' => [$amani->id => '15', $brian->id => '7.5'], 'absent' => [$chebet->id]])->assertOk();
        $second = $this->sba($class, $area, ['name' => 'SBA 2', 'scoring' => 'rubric', 'out_of' => null, 'sub_strand_ids' => [$sub->id]]);
        $this->putJson(route('assessments.levels.update', $second), ['sub_strand_id' => $sub->id, 'levels' => [$amani->id => 'ME']])->assertOk();

        $this->get(route('sba.show', [$class, $area]))->assertSee(route('sba.keying-sheet', [$class, $area]));
        $this->get(route('sba.keying-sheet', [$class, $area]))->assertOk()
            ->assertSee(__('sba.keying.placeholder'))
            ->assertSeeInOrder(['0001', 'Amani Otieno', '15/20 EE', 'ME', '0002', 'Brian Kiprop', '7.5/20 AE', '0003', 'Chebet Wanjiru', 'ABS']);

        $csv = $this->get(route('sba.export', [$class, $area]))->assertOk()->assertDownload('sba-grade-7-east-test-area.csv')->streamedContent();
        $this->assertSame([
            "\u{FEFF}\"Admission number\",Learner,\"SBA 1\",\"SBA 2\"",
            '0001,"Amani Otieno","15/20 EE",ME',
            '0002,"Brian Kiprop","7.5/20 AE",',
            '0003,"Chebet Wanjiru",ABS,',
        ], explode("\n", trim($csv)));
    }

    public function test_marking_uploaded_to_knec_makes_it_done_and_stops_reminders(): void
    {
        $teacher = $this->signInAsTeacher();
        [$class, $area] = $this->setUpClass();
        $deadline = $this->deadline(['required_assessments' => 1, 'due_on' => '2026-10-14']);

        $this->putJson(route('sba.uploaded', [$class, $area]), ['uploaded_on' => '2026-09-29'])->assertStatus(422)->assertJsonValidationErrors('uploaded_on');
        $this->putJson(route('sba.uploaded', [$class, $area]), ['uploaded_on' => '2026-09-27', 'school_id' => 99])
            ->assertOk()->assertJson(['redirect' => route('sba.show', [$class, $area])]);

        $upload = KnecUpload::acrossSchools()->sole();
        $this->assertSame([$teacher->school_id, $class->id, $deadline->id, '2026-09-27', $teacher->id], [$upload->school_id, $upload->school_class_id, $upload->sba_deadline_id, $upload->uploaded_on->toDateString(), $upload->uploaded_by]);

        // Marking again changes the date; there is still one.
        $this->putJson(route('sba.uploaded', [$class, $area]), ['uploaded_on' => '2026-09-28'])->assertOk();
        $this->assertSame('2026-09-28', KnecUpload::acrossSchools()->sole()->uploaded_on->toDateString());

        $this->get(route('sba.index'))->assertSee(__('sba.upload.badge'));
        $this->get(route('sba.show', [$class, $area]))->assertSee(__('sba.upload.done_on', ['date' => '28 Sep 2026']));
        $this->assertSame(0, app(ReminderEngine::class)->run(Carbon::parse('2026-10-07 07:00')));

        // A colleague can't mark it.
        $this->switchTo($this->userWithRole(Role::Teacher, ['school_id' => $teacher->school_id]));
        $this->deleteJson(route('sba.uploaded.destroy', [$class, $area]))->assertNotFound();

        $this->switchTo($teacher);
        $this->deleteJson(route('sba.uploaded.destroy', [$class, $area]))->assertOk();
        $this->assertSame(0, KnecUpload::acrossSchools()->count());
        $this->assertSame(1, app(ReminderEngine::class)->run(Carbon::parse('2026-10-12 07:00')));
    }
}
