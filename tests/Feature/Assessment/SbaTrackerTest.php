<?php

// tests/Feature/Assessment/SbaTrackerTest.php

namespace Tests\Feature\Assessment;

use App\Enums\Role;
use App\Enums\SbaStatus;
use App\Models\Assessment;
use App\Models\KnecDocument;
use App\Models\Learner;
use App\Models\LearningArea;
use App\Models\LearningAreaLink;
use App\Models\SbaScheduleEntry;
use App\Models\SchoolClass;
use App\Models\Strand;
use App\Models\SubStrand;
use App\Models\User;
use App\Services\Reminders\ReminderEngine;
use App\Support\Assessment\SbaTracker;
use App\Support\Knec\LearningAreaMatcher;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * The SBA tracker built on KNEC's schedule: cards per entry, class and learning area, statuses worked out
 * from the dates, the linked SBA assessment and the "uploaded" mark; matching KNEC's names; reminders.
 */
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
        app()->forgetScopedInstances();

        return $this->signIn($user->fresh());
    }

    /**
     * A Grade 4 class with three learners and the school's "Science and Technology" (with one sub-strand),
     * taught by the signed-in teacher.
     *
     * @return array{SchoolClass, LearningArea, list<Learner>, SubStrand}
     */
    private function setUpClass(int $grade = 4, string $areaName = 'Science and Technology'): array
    {
        $teacher = auth()->user();
        $teacher->school->forceFill(['grades' => [3, 4, 5, 7, 8, 9]])->save();
        $this->postJson('/classes', ['grade' => $grade, 'stream' => 'East', 'year' => 2026])->assertOk();
        $class = SchoolClass::acrossSchools()->latest('id')->firstOrFail();

        $area = (new LearningArea)->forceFill(['school_id' => $teacher->school_id, 'grade' => $grade, 'name' => $areaName, 'created_by' => $teacher->id]);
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

    /**
     * @param  array<string, mixed>  $input
     */
    private function entry(array $input = []): SbaScheduleEntry
    {
        $entry = (new SbaScheduleEntry)->forceFill([
            'section' => '12.2', 'page' => 3, 'level_label' => 'Grade 4', 'grades' => [4], 'tool_type' => 'project',
            'learning_areas' => ['Creative Arts & Sports', 'Science & Technology'], 'opens_on' => '2026-10-05', 'upload_by' => '2026-10-30', ...$input,
        ]);
        $entry->save();

        return $entry;
    }

    private function sba(SchoolClass $class, LearningArea $area, ?SbaScheduleEntry $entry = null, array $input = []): Assessment
    {
        $this->postJson(route('assessments.store'), [
            'subject' => $class->id.'-'.$area->id, 'name' => 'SBA 1', 'type' => 'sba', 'assessed_on' => '2026-10-06', 'scoring' => 'marks', 'out_of' => 20,
            'sba_schedule_entry_id' => $entry?->id, ...$input,
        ])->assertOk();

        return Assessment::acrossSchools()->latest('id')->firstOrFail();
    }

    /**
     * @return array<string, mixed>
     */
    private function card(User $teacher, ?Carbon $now = null): array
    {
        app()->forgetScopedInstances();
        $cards = SbaTracker::forUser($teacher->fresh(), $now);
        $this->assertCount(1, $cards);

        return $cards[0];
    }

    private function showUrl(SbaScheduleEntry $entry, SchoolClass $class, ?LearningArea $area): string
    {
        return route('sba.show', array_filter(['entry' => $entry->id, 'class' => $class->id, 'area' => $area?->id]));
    }

    public function test_each_status_follows_the_dates_the_scores_and_the_upload(): void
    {
        $teacher = $this->signInAsTeacher();
        [$class, $area, [$amani, $brian, $chebet]] = $this->setUpClass();
        $entry = $this->entry();

        // Before the tools open.
        $card = $this->card($teacher);
        $this->assertSame([SbaStatus::NotOpen, 7, 32], [$card['status'], $card['opens_in'], $card['upload_in']]);
        $this->get(route('sba.index'))->assertOk()
            ->assertSee('Grade 4 East · Science and Technology')
            ->assertSee(__('sba.status.not_open'))
            ->assertSee(trans_choice('sba.opens_in', 7, ['count' => 7]));

        // The day they open: administer and score, with the CBA portal.
        $this->travelTo(Carbon::parse('2026-10-05 08:00'));
        $this->assertSame(SbaStatus::Open, $this->card($teacher)['status']);
        $this->get($this->showUrl($entry, $class, $area))->assertOk()
            ->assertSee(__('sba.next.open'))
            ->assertSee('https://cba.knec.ac.ke')
            ->assertSee(__('sba.detail.all_missing'));

        // The SBA assessment made from the card is linked: scores in TEOS, x of y.
        $sba = $this->sba($class, $area, $entry);
        $this->assertSame($entry->id, $sba->sba_schedule_entry_id);
        $this->putJson(route('assessments.marks.update', $sba), ['marks' => [$amani->id => '15', $brian->id => '12'], 'absent' => [$chebet->id]])->assertOk();

        $card = $this->card($teacher);
        $this->assertSame([SbaStatus::Scoring, 2, 3], [$card['status'], $card['scored_count'], $card['total']]);
        $this->assertSame(['Chebet Wanjiru'], $card['missing']->pluck('full_name')->all());
        $this->get(route('sba.index'))->assertSee(__('sba.scored', ['scored' => 2, 'total' => 3]))->assertSee(__('sba.status.scoring'));

        // Past the last upload date without the mark: overdue.
        $this->travelTo(Carbon::parse('2026-10-31 08:00'));
        $card = $this->card($teacher);
        $this->assertSame([SbaStatus::Overdue, -1], [$card['status'], $card['upload_in']]);
        $this->get(route('sba.index'))->assertSee(trans_choice('sba.upload_late', 1, ['count' => 1]));

        // Marked uploaded (the date can't be in the future): done.
        $this->putJson(route('sba.uploaded', ['entry' => $entry->id, 'class' => $class->id]), ['area' => $area->id, 'uploaded_on' => '2026-11-02'])->assertJsonValidationErrors('uploaded_on');
        $this->putJson(route('sba.uploaded', ['entry' => $entry->id, 'class' => $class->id]), ['area' => $area->id, 'uploaded_on' => '2026-10-31'])->assertOk();
        $this->assertSame(SbaStatus::Uploaded, $this->card($teacher)['status']);

        $this->deleteJson(route('sba.uploaded.destroy', ['entry' => $entry->id, 'class' => $class->id]), ['area' => $area->id])->assertOk();
        $this->assertSame(SbaStatus::Overdue, $this->card($teacher)['status']);
    }

    public function test_the_status_filter_and_an_existing_assessment_can_be_linked(): void
    {
        $teacher = $this->signInAsTeacher();
        [$class, $area] = $this->setUpClass();
        $entry = $this->entry(['opens_on' => '2026-09-20']);
        $this->entry(['opens_on' => '2026-10-20', 'upload_by' => '2026-11-10', 'learning_areas' => ['Science & Technology'], 'section' => '12.9']);

        $this->get(route('sba.index', ['status' => 'open']))->assertOk()->assertSee(__('sba.filter_status', ['status' => __('sba.status.open'), 'count' => 1]));
        $this->assertCount(1, $this->getCards($teacher, 'open'));

        // An SBA assessment made earlier, then linked from the card.
        $sba = $this->sba($class, $area);
        $this->assertNull($sba->sba_schedule_entry_id);
        $this->putJson(route('sba.link', ['entry' => $entry->id, 'class' => $class->id]), ['area' => $area->id, 'assessment_id' => $sba->id])->assertOk();
        $this->assertSame($entry->id, $sba->fresh()->sba_schedule_entry_id);

        // A CAT isn't SBA: refused.
        $cat = $this->sba($class, $area, input: ['type' => 'cat', 'name' => 'CAT']);
        $this->putJson(route('sba.link', ['entry' => $entry->id, 'class' => $class->id]), ['area' => $area->id, 'assessment_id' => $cat->id])->assertJsonValidationErrors('assessment_id');
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function getCards(User $teacher, string $status): array
    {
        app()->forgetScopedInstances();

        return array_values(array_filter(SbaTracker::forUser($teacher->fresh()), fn ($card) => $card['status']->value === $status));
    }

    public function test_entries_only_apply_to_their_grades_and_this_year(): void
    {
        $teacher = $this->signInAsTeacher();
        $this->setUpClass(grade: 7, areaName: 'Science and Technology');

        $this->entry(); // Grade 4 only
        $this->entry(['grades' => [4, 5], 'level_label' => 'Grade 4 and Grade 5']);
        $this->entry(['grades' => [], 'level_label' => 'SNE Intermediate Level']);
        $this->assertSame([], SbaTracker::forUser($teacher->fresh()));

        // A 2024 entry for Grade 7: history only, closed.
        $this->entry(['grades' => [7], 'level_label' => 'Grade 7 (SAMPLE past)', 'opens_on' => '2024-07-01', 'upload_by' => '2024-07-31']);
        $this->assertSame([], SbaTracker::forUser($teacher->fresh()));
        $this->get(route('sba.index'))->assertOk()->assertSee(__('sba.past_years', ['count' => 1]))->assertDontSee('Grade 7 (SAMPLE past)');
        $this->get(route('sba.index', ['view' => 'past']))->assertOk()->assertSee('Grade 7 (SAMPLE past)')->assertSee(__('knec.closed'));

        // A past schedule for other grades only: "Your grades" says so, "All grades" shows it.
        $this->entry(['grades' => [4], 'level_label' => 'Grade 4 (SAMPLE past)', 'opens_on' => '2024-07-01', 'upload_by' => '2024-07-31']);
        $this->get(route('sba.index', ['view' => 'past']))->assertOk()->assertSee(__('sba.past_years', ['count' => 2]))->assertDontSee('Grade 4 (SAMPLE past)');
        $this->get(route('sba.index', ['view' => 'past', 'grades' => 'all']))->assertOk()->assertSee('Grade 4 (SAMPLE past)')->assertSee('Grade 7 (SAMPLE past)');

        $this->entry(['grades' => [7], 'level_label' => 'Grade 7']);
        $this->assertCount(1, SbaTracker::forUser($teacher->fresh()));
    }

    public function test_learning_areas_match_by_name_with_aliases_or_a_link_set_once(): void
    {
        $matcher = new LearningAreaMatcher;
        $this->assertSame(LearningAreaMatcher::key('Science and Technology'), LearningAreaMatcher::key('Science & Technology'));
        $this->assertSame(LearningAreaMatcher::key('Mathematics'), LearningAreaMatcher::key('Mathematics Activities'));
        $this->assertSame(LearningAreaMatcher::canonical(LearningAreaMatcher::key('CRE')), LearningAreaMatcher::canonical(LearningAreaMatcher::key('Religious Education (CRE/IRE/HRE)')));

        $teacher = $this->signInAsTeacher();
        [$class, $sciTech] = $this->setUpClass(areaName: 'SCIENCE AND TECHNOLOGY');
        $this->assertSame($sciTech->id, $matcher->area($teacher->school_id, $class->grade, 'Science & Technology')?->id);

        // KNEC's "Creative Arts & Sports" isn't a name the school uses: asked once.
        $arts = (new LearningArea)->forceFill(['school_id' => $teacher->school_id, 'grade' => 4, 'name' => 'Art and Sport', 'created_by' => $teacher->id]);
        $arts->save();
        $this->postJson('/assignments', ['class_id' => $class->id, 'learning_area_ids' => [$sciTech->id, $arts->id]])->assertOk();
        $this->entry();

        $this->assertCount(1, SbaTracker::forUser($teacher->fresh()));
        $this->get(route('sba.index'))->assertSee(trans_choice('sba.unmatched', 1, ['count' => 1]));
        $this->get(route('sba.links'))->assertOk()->assertSee('Creative Arts &amp; Sports', false)->assertSee('Art and Sport');

        // A learning area from another grade isn't accepted.
        $grade5 = (new LearningArea)->forceFill(['school_id' => $teacher->school_id, 'grade' => 5, 'name' => 'Grade 5 Arts', 'created_by' => $teacher->id]);
        $grade5->save();
        $key = '4|'.LearningAreaMatcher::key('Creative Arts & Sports');
        $this->putJson(route('sba.links.update'), ['links' => [$key => $grade5->id]])->assertJsonValidationErrors("links.{$key}");

        $this->putJson(route('sba.links.update'), ['links' => [$key => $arts->id]])->assertOk();
        $this->assertSame($arts->id, LearningAreaLink::query()->sole()->learning_area_id);
        $this->assertCount(2, SbaTracker::forUser($teacher->fresh()));
        $this->get(route('sba.index'))->assertDontSee(trans_choice('sba.unmatched', 1, ['count' => 1]));
        $this->get(route('sba.links'))->assertSee(__('sba.links.none'));

        // The link is the school's: a colleague teaching Grade 4 Art and Sport gets the card without being asked.
        $colleague = $this->userWithRole(Role::Teacher, ['school_id' => $teacher->school_id]);
        app()->forgetScopedInstances();
        $this->assertSame($arts->id, app(LearningAreaMatcher::class)->area($teacher->school_id, $class->grade, 'Creative Arts and Sports')?->id);
        $this->assertSame([], SbaTracker::forUser($colleague));
    }

    public function test_we_dont_teach_it_is_remembered(): void
    {
        $teacher = $this->signInAsTeacher();
        $this->setUpClass();
        $this->entry(['learning_areas' => ['Kenyan Sign Language']]);

        $this->get(route('sba.index'))->assertSee(trans_choice('sba.unmatched', 1, ['count' => 1]));
        $this->putJson(route('sba.links.update'), ['links' => ['4|'.LearningAreaMatcher::key('Kenyan Sign Language') => 'none']])->assertOk();

        $this->assertNull(LearningAreaLink::query()->sole()->learning_area_id);
        $this->get(route('sba.index'))->assertDontSee(trans_choice('sba.unmatched', 1, ['count' => 1]));
        $this->assertSame([], SbaTracker::forUser($teacher->fresh()));
    }

    public function test_an_integrated_assessment_is_one_card_for_the_class_teacher(): void
    {
        $teacher = $this->signInAsTeacher();
        [$class, $area] = $this->setUpClass(grade: 3, areaName: 'Mathematics Activities');
        $entry = $this->entry(['grades' => [3], 'level_label' => 'Grade 3 and Foundation Level', 'tool_type' => 'integrated', 'learning_areas' => [], 'notes' => 'Integrated Learning Assessment']);

        $card = $this->card($teacher);
        $this->assertNull($card['area']);
        $this->get(route('sba.index'))->assertSee('Grade 3 East · '.__('sba.whole_class'));
        $this->get($this->showUrl($entry, $class, null))->assertOk()
            ->assertSee(e(route('assessments.create', ['entry' => $entry->id, 'class' => $class->id])), false);

        // The class teacher links an SBA assessment of any of the class's learning areas.
        $this->travelTo(Carbon::parse('2026-10-06 08:00'));
        $sba = $this->sba($class, $area, $entry);
        $this->assertSame($entry->id, $sba->sba_schedule_entry_id);
        $this->assertSame(SbaStatus::Scoring, $this->card($teacher)['status']);

        // Asking for it with a learning area: that card doesn't exist.
        $this->get($this->showUrl($entry, $class, $area))->assertNotFound();
    }

    public function test_only_the_teacher_who_may_work_on_it_opens_a_card(): void
    {
        $teacher = $this->signInAsTeacher();
        [$class, $area] = $this->setUpClass();
        $entry = $this->entry();

        $this->get($this->showUrl($entry, $class, $area))->assertOk();

        // A colleague in a teacher-mode school doesn't see another teacher's own class at all.
        $colleague = $this->userWithRole(Role::Teacher, ['school_id' => $teacher->school_id]);
        $this->switchTo($colleague);
        $this->get($this->showUrl($entry, $class, $area))->assertNotFound();
        $this->putJson(route('sba.uploaded', ['entry' => $entry->id, 'class' => $class->id]), ['area' => $area->id, 'uploaded_on' => '2026-09-28'])->assertNotFound();

        $this->switchTo($this->userWithRole(Role::Teacher));
        $this->get($this->showUrl($entry, $class, $area))->assertNotFound();
    }

    public function test_reminders_when_tools_open_and_before_the_last_upload_date_only_with_work_left(): void
    {
        $teacher = $this->signInAsTeacher();
        [$class, $area, $learners] = $this->setUpClass();
        $entry = $this->entry(['opens_on' => '2026-10-05', 'upload_by' => '2026-10-30']);

        // A colleague in the same school who doesn't teach it is never reminded.
        $colleague = $this->userWithRole(Role::Teacher, ['school_id' => $teacher->school_id]);

        $engine = app(ReminderEngine::class);
        $this->assertSame(0, $engine->run(Carbon::parse('2026-10-04 07:00')));
        $this->assertSame(1, $engine->run(Carbon::parse('2026-10-05 07:00')));
        $this->assertContains(__('sba.reminder.opens', ['subject' => 'Grade 4 East Science and Technology', 'tool' => __('knec.tool_types.project')]), $this->reminderTitles($teacher));

        $this->assertSame(0, $engine->run(Carbon::parse('2026-10-15 07:00')));
        $this->assertSame(1, $engine->run(Carbon::parse('2026-10-16 07:00'))); // 14 days before
        $this->assertSame(0, $engine->run(Carbon::parse('2026-10-16 07:01')));
        $this->assertSame(1, $engine->run(Carbon::parse('2026-10-23 07:00'))); // 7
        $this->assertContains(trans_choice('sba.reminder.due', 7, ['subject' => 'Grade 4 East Science and Technology', 'count' => 7]), $this->reminderTitles($teacher));
        $this->assertSame(1, $engine->run(Carbon::parse('2026-10-27 07:00'))); // 3

        $this->assertSame(0, DatabaseNotification::query()->where('notifiable_id', $colleague->id)->count());

        // Uploaded: no more reminders (the 1-day one doesn't come).
        $this->travelTo(Carbon::parse('2026-10-28 09:00'));
        $this->putJson(route('sba.uploaded', ['entry' => $entry->id, 'class' => $class->id]), ['area' => $area->id, 'uploaded_on' => '2026-10-28'])->assertOk();
        $this->assertSame(0, $engine->run(Carbon::parse('2026-10-29 07:00')));
    }

    /**
     * @return list<string>
     */
    private function reminderTitles(User $user): array
    {
        return DatabaseNotification::query()->where('notifiable_id', $user->id)->get()->map(fn ($notification) => (string) $notification->data['title'])->all();
    }

    public function test_today_counts_sba_work_that_is_open_or_late(): void
    {
        $this->signInAsTeacher();
        [$class, $area] = $this->setUpClass();
        $this->entry(['opens_on' => '2026-09-20', 'upload_by' => '2026-10-05']);

        $this->get('/')->assertOk()->assertSee(trans_choice('today.sba_missing', 1, ['count' => 1, 'date' => '5 Oct']));

        $this->travelTo(Carbon::parse('2026-10-07 09:00'));
        $this->get('/')->assertSee(trans_choice('today.sba_late', 1, ['count' => 1]))->assertSee(route('sba.index', ['status' => 'overdue']), false);
    }

    public function test_the_keying_sheet_shows_levels_one_to_four_with_their_labels(): void
    {
        $this->signInAsTeacher();
        [$class, $area, [$amani, $brian, $chebet], $sub] = $this->setUpClass();
        $entry = $this->entry(['opens_on' => '2026-09-20']);

        $first = $this->sba($class, $area, $entry);
        $this->putJson(route('assessments.marks.update', $first), ['marks' => [$amani->id => '15', $brian->id => '7.5'], 'absent' => [$chebet->id]])->assertOk();
        $second = $this->sba($class, $area, $entry, ['name' => 'SBA 2', 'scoring' => 'rubric', 'out_of' => null, 'sub_strand_ids' => [$sub->id]]);
        $this->putJson(route('assessments.levels.update', $second), ['sub_strand_id' => $sub->id, 'levels' => [$amani->id => 'ME']])->assertOk();

        $params = ['entry' => $entry->id, 'class' => $class->id, 'area' => $area->id];
        $this->get(route('sba.keying-sheet', $params))->assertOk()
            ->assertSee(__('sba.keying.placeholder'))
            ->assertSee(__('sba.keying.legend'))
            ->assertSeeInOrder(['0001', 'Amani Otieno', '15/20 4 EE', '3 ME', '0002', 'Brian Kiprop', '7.5/20 2 AE', '0003', 'Chebet Wanjiru', 'ABS']);

        $csv = $this->get(route('sba.export', $params))->assertOk()->assertDownload('sba-grade-4-east-science-and-technology.csv')->streamedContent();
        $this->assertSame([
            "\u{FEFF}\"Admission number\",Learner,\"SBA 1\",\"SBA 2\"",
            '0001,"Amani Otieno","15/20 4 EE","3 ME"',
            '0002,"Brian Kiprop","7.5/20 2 AE",',
            '0003,"Chebet Wanjiru",ABS,',
        ], explode("\n", trim($csv)));
    }

    public function test_the_card_cites_its_source_page(): void
    {
        $this->artisan('teos:knec-documents', ['--load' => true])->assertSuccessful();
        $circular = KnecDocument::query()->where('type', 'circular')->sole();
        $this->signInAsTeacher();
        [$class, $area] = $this->setUpClass();
        $entry = $this->entry(['knec_document_id' => $circular->id]);

        $this->get(route('sba.index'))->assertSee('KNEC circular KNEC/GEN/TD/CIR/CBA/2024/001, p.3')
            ->assertSee(route('knec-documents.show', ['document' => $circular->id, 'page' => 3]), false);
        $this->get($this->showUrl($entry, $class, $area))->assertOk()->assertSee(__('sba.detail.knec_name', ['name' => 'Science & Technology']));
    }

    public function test_an_assessment_can_only_be_linked_to_an_entry_that_applies(): void
    {
        $this->signInAsTeacher();
        [$class, $area] = $this->setUpClass();
        $otherGrade = $this->entry(['grades' => [5]]);

        $this->postJson(route('assessments.store'), [
            'subject' => $class->id.'-'.$area->id, 'name' => 'SBA', 'type' => 'sba', 'assessed_on' => '2026-09-28', 'scoring' => 'marks', 'out_of' => 20,
            'sba_schedule_entry_id' => $otherGrade->id,
        ])->assertJsonValidationErrors('sba_schedule_entry_id');

        // Not SBA: the entry is dropped.
        $cat = $this->sba($class, $area, $this->entry(), ['type' => 'cat', 'name' => 'CAT']);
        $this->assertNull($cat->sba_schedule_entry_id);
    }
}
