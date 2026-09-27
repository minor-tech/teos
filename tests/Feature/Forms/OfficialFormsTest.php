<?php

// tests/Feature/Forms/OfficialFormsTest.php

namespace Tests\Feature\Forms;

use App\Models\Assessment;
use App\Models\FormDocument;
use App\Models\Learner;
use App\Models\LearningArea;
use App\Models\SchoolClass;
use App\Models\TimetableSlot;
use App\Models\TlarEntry;
use App\Models\User;
use App\Support\Forms\FormCatalog;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * The KJSEA and KPSEA certificates (AI drafts from first names and records only, suggestions, the prepare and
 * issue flow) and the TSC Teacher Lesson Attendance Register from the timetable.
 */
class OfficialFormsTest extends TestCase
{
    private const ANTHROPIC = 'https://api.anthropic.com/v1/messages';

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2026-09-30 10:00'));
        config(['teos.ai.provider' => 'anthropic', 'teos.ai.providers.anthropic.api_key' => 'test-key']);
    }

    /**
     * @return array{SchoolClass, Learner, LearningArea}
     */
    private function classOf(int $grade): array
    {
        $teacher = auth()->user();
        $teacher->school->forceFill(['grades' => [6, 9]])->save();
        $this->postJson('/classes', ['grade' => $grade, 'stream' => 'East', 'year' => 2026])->assertOk();
        $class = SchoolClass::acrossSchools()->latest('id')->firstOrFail();
        $this->postJson('/learners', ['class_id' => $class->id, 'admission_number' => '0001', 'first_name' => 'Amani', 'last_name' => 'Otieno', 'gender' => 'female'])->assertOk();
        $learner = Learner::acrossSchools()->latest('id')->firstOrFail();
        $learner->forceFill(['upi' => 'SECRET-UPI-77', 'date_of_birth' => '2011-03-14', 'assessment_number' => 'SECRET-ASN-55', 'guardian_name' => 'Secret Parent', 'birth_certificate_number' => 'SECRET-BC-9'])->save();

        $area = (new LearningArea)->forceFill(['school_id' => $teacher->school_id, 'grade' => $grade, 'name' => 'Test Mathematics', 'created_by' => $teacher->id]);
        $area->save();
        $this->postJson('/assignments', ['class_id' => $class->id, 'learning_area_ids' => [$area->id]])->assertOk();

        return [$class->load('stream'), $learner, $area];
    }

    private function claude(array $texts): array
    {
        return [
            'type' => 'message', 'model' => 'claude-sonnet-5', 'stop_reason' => 'end_turn', 'usage' => ['input_tokens' => 700, 'output_tokens' => 300],
            'content' => [['type' => 'text', 'text' => json_encode(['texts' => $texts])]],
        ];
    }

    public function test_ai_drafts_the_certificate_texts_from_first_names_and_records_only(): void
    {
        $this->signInAsTeacher();
        [$class, $amani, $area] = $this->classOf(9);

        // A result at "Meeting Expectation" or better: two competencies suggested.
        $this->postJson(route('assessments.store'), ['subject' => $class->id.'-'.$area->id, 'name' => 'CAT 1', 'type' => 'cat', 'assessed_on' => '2026-09-28', 'scoring' => 'marks', 'out_of' => 20])->assertOk();
        $this->putJson(route('assessments.marks.update', Assessment::acrossSchools()->sole()), ['marks' => [$amani->id => '16']])->assertOk();

        $this->postJson(route('forms.prepare-class', ['form' => FormCatalog::KJSEA, 'class' => $class->id]))->assertOk();
        $document = FormDocument::query()->sole();
        $this->assertSame(['critical_thinking', 'learning_to_learn'], $document->data['ticks']['competencies']);
        $this->get(route('forms.document', $document))->assertSee('★')->assertSee(__('forms.suggested_help'));

        // An approved text is kept; the others are drafted.
        $this->putJson(route('forms.document.update', $document), ['ai' => ['pci_health' => ['text' => 'Written by the teacher.', 'approved' => '1']]])->assertOk();
        Http::fake([self::ANTHROPIC => Http::response($this->claude([
            'pci_citizenship' => 'Amani takes part in class meetings.', 'pci_life_skills' => 'Amani works well with others.',
            'pci_social_economic' => 'Amani understands saving.', 'cocurricular' => 'Amani is active in games.',
        ]))]);

        $this->postJson(route('forms.draft-class', ['form' => FormCatalog::KJSEA, 'class' => $class->id]))->assertOk();

        $document->refresh();
        $this->assertSame(['text' => 'Amani takes part in class meetings.', 'approved' => false, 'drafted' => true], $document->data['ai']['pci_citizenship']);
        $this->assertSame('Written by the teacher.', $document->data['ai']['pci_health']['text']);
        $this->assertSame('done', $document->data['ai_status']['state']);
        $this->get(route('forms.document', $document))->assertSee(__('forms.ai_draft'));

        // Only the first name and records went to the AI: no surname, admission number or record fields.
        Http::assertSent(function (Request $request): bool {
            $sent = json_encode($request->data());

            foreach (['Otieno', '0001', 'SECRET-UPI-77', '2011', 'SECRET-ASN-55', 'Secret Parent', 'SECRET-BC-9'] as $private) {
                if (str_contains($sent, $private)) {
                    return false;
                }
            }

            return str_contains($sent, 'Amani') && str_contains($sent, 'Test Mathematics') && str_contains($sent, 'EE (Exceeding Expectation)');
        });

        // Editing a draft removes the "AI draft" mark.
        $this->putJson(route('forms.document.update', $document), ['ai' => ['pci_citizenship' => ['text' => 'Amani chairs class meetings.', 'approved' => '1']]])->assertOk();
        $this->assertFalse($document->fresh()->data['ai']['pci_citizenship']['drafted']);
    }

    public function test_drafting_follows_the_real_data_switch(): void
    {
        $this->signInAsTeacher();
        [$class] = $this->classOf(9);
        $this->postJson(route('forms.prepare-class', ['form' => FormCatalog::KJSEA, 'class' => $class->id]))->assertOk();
        Http::fake();

        config(['teos.ai.real_data_allowed' => false]);
        $this->app['env'] = 'production';
        $this->withoutMiddleware(PreventRequestForgery::class);
        $this->postJson(route('forms.document.draft', FormDocument::query()->sole()))->assertJsonValidationErrors('form');
        Http::assertNothingSent();
    }

    public function test_the_kpsea_certificate_is_prepared_for_grade_6(): void
    {
        $this->signInAsTeacher();
        [$class, $amani] = $this->classOf(6);
        $amani->forceFill(['admitted_on' => '2021-01-04', 'admitted_grade' => 1, 'left_on' => '2026-09-25', 'left_grade' => 6])->save();

        $this->get(route('forms.show', FormCatalog::KPSEA))->assertOk()->assertSee('Amani Otieno');
        $this->postJson(route('forms.prepare-learner', ['form' => FormCatalog::KPSEA, 'class' => $class->id, 'learner' => $amani->id]))->assertOk();
        $document = FormDocument::query()->sole();

        $this->putJson(route('forms.document.update', $document), ['input' => ['course_completed' => 'Primary education, Grades 1–6']])->assertOk();
        $this->get(route('forms.document.print', $document))->assertOk()
            ->assertSee('SECRET-ASN-55')->assertSee('4 January 2021')->assertSee('Grade 6')->assertSee('Primary education, Grades 1–6')
            ->assertSee(__('forms.fields.csl'));

        // The KJSEA certificate isn't offered for Grade 6.
        $this->postJson(route('forms.prepare-learner', ['form' => FormCatalog::KJSEA, 'class' => $class->id, 'learner' => $amani->id]))->assertForbidden();
    }

    public function test_the_tlar_fills_itself_from_the_timetable(): void
    {
        $teacher = $this->signInAsTeacher();
        [$class, , $area] = $this->classOf(9);
        foreach ([[1, 1], [1, 3], [3, 2]] as [$day, $lesson]) {
            (new TimetableSlot)->forceFill(['school_id' => $teacher->school_id, 'teacher_id' => $teacher->id, 'day' => $day, 'lesson' => $lesson, 'school_class_id' => $class->id, 'learning_area_id' => $area->id])->save();
        }

        $this->assertSame(route('forms.tlar'), route('forms.show', FormCatalog::TLAR));
        $page = $this->get(route('forms.tlar', ['class' => $class->id]))->assertOk()
            ->assertSee(__('tlar.week_of', ['date' => '28 Sep 2026']))
            ->assertSee('Test Mathematics')
            ->assertSee($teacher->name)
            ->assertSee(__('tlar.entries_off'));
        $this->assertSame(3, substr_count($page->getContent(), 'teos-tlar-lesson-head'));

        // Printed with blank class-secretary columns.
        $this->get(route('forms.tlar.print', ['class' => $class->id]))->assertOk()->assertSee(__('tlar.secretary_sign'))->assertSee('08:00');

        // Entries only when the school keeps them in TEOS.
        $this->putJson(route('forms.tlar.save', $class), ['entries' => ['2026-09-28|1' => ['taught' => '1']]])->assertJsonValidationErrors('entries');
        $this->putJson(route('forms.tlar.settings'), ['enabled' => '1'])->assertOk();

        $this->putJson(route('forms.tlar.save', $class), ['week' => '2026-09-28', 'entries' => [
            '2026-09-28|1' => ['taught' => '1', 'time_in' => '08:02', 'time_out' => '08:40', 'assignment_given' => '1'],
            '2026-09-28|3' => ['taught' => '0'],
            '2026-09-28|5' => ['taught' => '1'],        // not on the timetable: ignored
            '2026-10-02|1' => ['taught' => '1'],        // a later day: ignored
            '2026-09-28|2' => ['time_in' => '25:99'],   // not a time
        ]])->assertJsonValidationErrors('entries.2026-09-28|2.time_in');

        $this->putJson(route('forms.tlar.save', $class), ['week' => '2026-09-28', 'entries' => [
            '2026-09-28|1' => ['taught' => '1', 'time_in' => '08:02', 'time_out' => '08:40', 'assignment_given' => '1'],
            '2026-09-28|3' => ['taught' => '0'],
            '2026-09-28|5' => ['taught' => '1'],
        ]])->assertOk();

        $this->assertSame(2, TlarEntry::query()->count());
        $this->get(route('forms.tlar', ['class' => $class->id]))->assertSeeInOrder([__('tlar.scheduled'), '3', __('tlar.taught_total'), '1', __('tlar.not_taught'), '1']);
        $this->get(route('forms.tlar.print', ['class' => $class->id]))->assertSee('08:02')->assertSee(__('tlar.yes'));
    }

    public function test_only_the_class_teacher_keeps_the_tlar(): void
    {
        $this->signInAsTeacher();
        [$class] = $this->classOf(9);

        $this->app['auth']->forgetGuards();
        $this->signIn(User::factory()->create());
        $this->syncPermissions();
        auth()->user()->assignRole('teacher');
        $this->putJson(route('forms.tlar.save', $class), ['entries' => []])->assertNotFound();
    }
}
