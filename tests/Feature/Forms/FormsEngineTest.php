<?php

// tests/Feature/Forms/FormsEngineTest.php

namespace Tests\Feature\Forms;

use App\Enums\Role;
use App\Models\FormDocument;
use App\Models\FormTemplate;
use App\Models\Learner;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\User;
use App\Support\Forms\FormCatalog;
use App\Support\Forms\FormData;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * The learner record, the forms engine (auto values, drafts, issue, lock, corrections), and official templates.
 */
class FormsEngineTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2026-09-28 10:00'));
        Storage::fake('local');
    }

    private function switchTo(User $user): User
    {
        $this->app['auth']->forgetGuards();
        $this->flushSession();

        return $this->signIn($user->fresh());
    }

    /**
     * A Grade 9 class (the signed-in user is its class teacher) with two learners.
     *
     * @return array{SchoolClass, Learner, Learner}
     */
    private function gradeNine(): array
    {
        $this->postJson('/classes', ['grade' => 9, 'stream' => 'East', 'year' => 2026])->assertOk();
        $class = SchoolClass::acrossSchools()->latest('id')->firstOrFail();
        foreach ([['0001', 'Amani', 'Otieno'], ['0002', 'Brian', 'Kiprop']] as [$adm, $first, $last]) {
            $this->postJson('/learners', ['class_id' => $class->id, 'admission_number' => $adm, 'first_name' => $first, 'last_name' => $last, 'gender' => 'female'])->assertOk();
        }
        $learners = Learner::acrossSchools()->orderBy('admission_number')->get();

        return [$class->load('stream'), $learners[0], $learners[1]];
    }

    public function test_the_learner_record_is_saved_checked_and_kept_when_not_sent(): void
    {
        $this->signInAsTeacher();
        [$class, $amani] = $this->gradeNine();

        $record = [
            'upi' => 'DEMO-UPI-001', 'date_of_birth' => '2011-03-14', 'birth_certificate_number' => 'SAMPLE123', 'assessment_number' => 'SAMPLE-ASN-1',
            'kpsea_index_number' => 'SAMPLE-KP-1', 'admitted_on' => '2024-01-08', 'admitted_grade' => 7, 'guardian_name' => 'Mary Otieno', 'guardian_phone' => '0712 345 678',
        ];
        $base = ['class_id' => $class->id, 'admission_number' => '0001', 'first_name' => 'Amani', 'last_name' => 'Otieno', 'gender' => 'female'];

        $this->putJson(route('learners.update', $amani), [...$base, 'date_of_birth' => '2030-01-01', 'upi' => 'bad<upi>', 'admitted_grade' => 12])
            ->assertJsonValidationErrors(['date_of_birth', 'upi', 'admitted_grade']);

        $this->putJson(route('learners.update', $amani), [...$base, ...$record])->assertOk();
        $fresh = $amani->fresh();
        $this->assertSame(['DEMO-UPI-001', '2011-03-14', 7, 'Mary Otieno'], [$fresh->upi, $fresh->date_of_birth->toDateString(), $fresh->admitted_grade->value, $fresh->guardian_name]);

        // A form that doesn't send them leaves them alone.
        $this->putJson(route('learners.update', $amani), $base)->assertOk();
        $this->assertSame('DEMO-UPI-001', $amani->fresh()->upi);

        $this->get(route('learners.edit', $amani))->assertOk()->assertSee(__('learners.record.title'))->assertSee('DEMO-UPI-001');

        // Another school never sees them.
        $this->switchTo($this->userWithRole(Role::Teacher));
        $this->get(route('learners.edit', $amani))->assertNotFound();
    }

    public function test_learner_details_come_from_a_spreadsheet_after_a_preview(): void
    {
        $this->signInAsTeacher();
        [, $amani, $brian] = $this->gradeNine();
        $brian->forceFill(['upi' => 'KEEP-ME'])->save();

        $csv = "admission_number,UPI,Date of Birth,grade_admitted,guardian_name\n"
            ."0001,DEMO-UPI-001,14/03/2011,Grade 7,Mary Otieno\n"
            ."0002,,40588,7,\n"
            ."0099,DEMO-UPI-999,2011-01-01,,\n"
            ."0001,,31/02/2011,,\n";

        $this->post(route('learners.details.upload'), ['file' => UploadedFile::fake()->createWithContent('details.csv', $csv)], ['Accept' => 'application/json'])->assertOk();
        $this->get(route('learners.details'))->assertOk()
            ->assertSee(trans_choice('learners.details.will_update', 2, ['count' => 2]))
            ->assertSee(__('learners.details.not_found', ['number' => '0099']));

        $this->postJson(route('learners.details.confirm'))->assertOk()->assertJson(['message' => trans_choice('learners.details.saved', 2, ['count' => 2])]);

        $this->assertSame(['DEMO-UPI-001', '2011-03-14', 7, 'Mary Otieno'], [$amani->fresh()->upi, $amani->fresh()->date_of_birth->toDateString(), $amani->fresh()->admitted_grade->value, $amani->fresh()->guardian_name]);
        // A blank cell changes nothing; an Excel date number is read as a date.
        $this->assertSame(['KEEP-ME', '2011-02-14'], [$brian->fresh()->upi, $brian->fresh()->date_of_birth->toDateString()]);

        $this->post(route('learners.details.upload'), ['file' => UploadedFile::fake()->createWithContent('x.csv', "name,dob\nA,2011-01-01\n")], ['Accept' => 'application/json'])->assertJsonValidationErrors('file');
    }

    public function test_every_auto_field_fills_from_teos_data(): void
    {
        $teacher = $this->signInAsTeacher();
        [$class, $amani] = $this->gradeNine();
        $teacher->school->forceFill(['head_name' => 'SAMPLE Head Name'])->save();
        $amani->forceFill(['upi' => 'DEMO-UPI-001', 'date_of_birth' => '2011-03-14', 'kpsea_index_number' => 'SAMPLE-KP-1', 'assessment_number' => null])->save();

        $auto = FormData::auto(FormCatalog::find(FormCatalog::KJSEA), $teacher->school->fresh(), $amani->fresh(), $class, 2026, null);

        $this->assertSame([
            'school_name' => $teacher->school->name,
            'learner_name' => 'Amani Otieno',
            'upi' => 'DEMO-UPI-001',
            'date_of_birth' => '14 March 2011',
            'assessment_number' => 'SAMPLE-KP-1',
            'year_completed' => '2026',
            'head_name' => 'SAMPLE Head Name',
        ], $auto);

        // KPSEA: dates and grades of admission and leaving.
        $amani->forceFill(['assessment_number' => 'SAMPLE-ASN-6', 'admitted_on' => '2021-01-04', 'admitted_grade' => 1, 'left_on' => '2026-03-31', 'left_grade' => 6])->save();
        $kpsea = FormData::auto(FormCatalog::find(FormCatalog::KPSEA), $teacher->school->fresh(), $amani->fresh(), $class, 2026, null);
        $this->assertSame(['SAMPLE-ASN-6', '4 January 2021', 'Grade 1', '31 March 2026', 'Grade 6'], [$kpsea['assessment_number'], $kpsea['admitted_on'], $kpsea['admitted_grade'], $kpsea['left_on'], $kpsea['left_grade']]);

        // Every data source of the catalogue resolves (no unknown keys).
        foreach (array_keys(FormData::sources()) as $source) {
            $this->assertIsString(FormData::value($source, $teacher->school->fresh(), $amani->fresh(), $class, 2026, null));
        }
    }

    public function test_the_forms_list_follows_the_teachers_grades_and_labels_the_template(): void
    {
        $this->signInAsTeacher();
        // A teacher who teaches Grade 7 (by choice, no class yet) doesn't see the Grade 9 certificate.
        $this->putJson(route('grades.mine.update'), ['grades' => [7]])->assertOk();
        $this->get(route('forms.index'))->assertOk()
            ->assertSee(__('forms.catalog.tlar.name'))
            ->assertDontSee(__('forms.catalog.kjsea_certificate.name'))
            ->assertSee(__('forms.template_teos'))
            ->assertDontSee('Official template');

        $this->gradeNine();
        $this->get(route('forms.index'))->assertSee(__('forms.catalog.kjsea_certificate.name'))->assertDontSee(__('forms.catalog.kpsea_certificate.name'));
    }

    public function test_the_class_is_prepared_in_one_go_then_edited_issued_locked_and_corrected(): void
    {
        $school = School::factory()->claimed()->create(['grades' => [9]]);
        $teacher = $this->signIn($this->userWithRole(Role::Teacher, ['school_id' => $school->id]));
        $admin = $this->userWithRole(Role::SchoolAdmin, ['school_id' => $school->id]);
        $this->switchTo($admin);
        $this->postJson('/classes', ['grade' => 9, 'stream' => 'East', 'year' => 2026, 'class_teacher_id' => $teacher->id])->assertOk();
        $class = SchoolClass::acrossSchools()->sole();
        foreach ([['0001', 'Amani'], ['0002', 'Brian']] as [$adm, $first]) {
            $this->postJson('/learners', ['class_id' => $class->id, 'admission_number' => $adm, 'first_name' => $first, 'last_name' => 'Otieno', 'gender' => 'female'])->assertOk();
        }

        $this->switchTo($teacher);
        $this->postJson(route('forms.prepare-class', ['form' => FormCatalog::KJSEA, 'class' => $class->id]))->assertOk()
            ->assertJson(['message' => trans_choice('forms.prepared', 2, ['count' => 2])]);
        $this->postJson(route('forms.prepare-class', ['form' => FormCatalog::KJSEA, 'class' => $class->id]))->assertOk()
            ->assertJson(['message' => trans_choice('forms.prepared', 0)]);
        $this->assertSame(2, FormDocument::query()->count());

        $document = FormDocument::query()->orderBy('id')->first();
        $this->get(route('forms.document', $document))->assertOk()->assertSee(__('forms.from_teos'))->assertSee(__('forms.missing'));

        $this->putJson(route('forms.document.update', $document), [
            'ticks' => ['competencies' => ['communication', 'citizenship'], 'values' => ['integrity', 'nonsense']],
        ])->assertJsonValidationErrors('ticks.values.1');
        $this->putJson(route('forms.document.update', $document), [
            'ticks' => ['competencies' => ['communication', 'citizenship'], 'values' => ['integrity']],
            'ai' => ['pci_citizenship' => ['text' => 'Takes part in class meetings.', 'approved' => '0']],
        ])->assertOk();

        // The class teacher prepares; only the head of institution issues.
        $this->postJson(route('forms.document.issue', $document))->assertForbidden();

        $this->switchTo($admin);
        $this->postJson(route('forms.document.issue', $document))->assertJsonValidationErrors('form');
        $this->putJson(route('forms.document.update', $document), ['ai' => ['pci_citizenship' => ['text' => 'Takes part in class meetings.', 'approved' => '1']]])->assertOk();
        $this->postJson(route('forms.document.issue', $document))->assertOk()->assertJson(['message' => __('forms.issued', ['number' => 'KJSEA-2026-0001'])]);

        $issued = $document->fresh();
        $this->assertSame([FormDocument::ISSUED, 'KJSEA-2026-0001', 'Amani Otieno'], [$issued->status, $issued->issue_number, $issued->data['auto']['learner_name']]);

        // Locked: nothing changes it.
        $this->putJson(route('forms.document.update', $issued), ['input' => []])->assertJsonValidationErrors('form');
        $this->postJson(route('forms.document.issue', $issued))->assertJsonValidationErrors('form');

        // A correction: a new version with who and why; issuing it supersedes the first.
        $this->postJson(route('forms.document.correct', $issued), ['reason' => 'x'])->assertJsonValidationErrors('reason');
        $this->postJson(route('forms.document.correct', $issued), ['reason' => 'Values ticked for the wrong learner'])->assertOk();
        $correction = FormDocument::query()->where('supersedes_id', $issued->id)->sole();
        $this->assertSame([2, FormDocument::DRAFT, 'Values ticked for the wrong learner', $admin->id], [$correction->version, $correction->status, $correction->correction_reason, $correction->prepared_by]);
        $this->assertSame(FormDocument::ISSUED, $issued->fresh()->status);

        $this->putJson(route('forms.document.update', $correction), ['ticks' => ['competencies' => ['communication'], 'values' => ['respect']]])->assertOk();
        $this->postJson(route('forms.document.issue', $correction))->assertOk();
        $this->assertSame(['KJSEA-2026-0001-V2', FormDocument::SUPERSEDED], [$correction->fresh()->issue_number, $issued->fresh()->status]);

        // The next learner's certificate gets the next number.
        $second = FormDocument::query()->where('version', 1)->where('status', FormDocument::DRAFT)->sole();
        $this->postJson(route('forms.document.issue', $second))->assertOk()->assertJson(['message' => __('forms.issued', ['number' => 'KJSEA-2026-0002'])]);
    }

    public function test_in_teacher_mode_the_class_owner_issues(): void
    {
        $this->signInAsTeacher();
        [$class, $amani] = $this->gradeNine();
        $this->postJson(route('forms.prepare-learner', ['form' => FormCatalog::KJSEA, 'class' => $class->id, 'learner' => $amani->id]))->assertOk();
        $this->postJson(route('forms.document.issue', FormDocument::query()->sole()))->assertOk();

        // A form for another grade can't be started here.
        $this->postJson(route('forms.prepare-learner', ['form' => FormCatalog::KPSEA, 'class' => $class->id, 'learner' => $amani->id]))->assertForbidden();
    }

    public function test_a_colleague_or_another_school_cannot_open_the_form(): void
    {
        $teacher = $this->signInAsTeacher();
        [$class] = $this->gradeNine();
        $this->postJson(route('forms.prepare-class', ['form' => FormCatalog::KJSEA, 'class' => $class->id]))->assertOk();
        $document = FormDocument::query()->first();

        $this->switchTo($this->userWithRole(Role::Teacher));
        $this->get(route('forms.document', $document))->assertNotFound();
        $this->get(route('forms.document.print', $document))->assertNotFound();
    }

    public function test_the_print_uses_the_teos_template_until_an_official_one_is_switched_on(): void
    {
        $teacher = $this->signInAsTeacher();
        [$class, $amani] = $this->gradeNine();
        $amani->forceFill(['upi' => 'DEMO-UPI-001'])->save();
        $this->postJson(route('forms.prepare-class', ['form' => FormCatalog::KJSEA, 'class' => $class->id]))->assertOk();
        $document = FormDocument::query()->where('learner_id', $amani->id)->sole();

        $this->get(route('forms.document.print', $document))->assertOk()
            ->assertSee(__('forms.template_teos'))
            ->assertSee(__('forms.draft_watermark'))
            ->assertSee('DEMO-UPI-001')
            ->assertDontSee('coat of arms', false);
        $this->get(route('forms.print-class', ['form' => FormCatalog::KJSEA, 'class' => $class->id]))->assertOk()->assertSee('Brian Kiprop');

        // The super admin uploads the official template, detects its fields (AI faked) and maps them.
        config(['teos.ai.provider' => 'anthropic', 'teos.ai.providers.anthropic.api_key' => 'test-key', 'teos.ai.real_data_allowed' => false]);
        Http::fake(['https://api.anthropic.com/v1/messages' => Http::response([
            'type' => 'message', 'model' => 'claude-sonnet-5', 'stop_reason' => 'end_turn', 'usage' => ['input_tokens' => 800, 'output_tokens' => 120],
            'content' => [['type' => 'text', 'text' => json_encode(['fields' => [
                ['label' => 'Name of learner', 'page' => 1, 'x' => 30, 'y' => 20, 'width' => 50, 'height' => 3, 'kind' => 'text'],
                ['label' => 'UPI', 'page' => 1, 'x' => 30, 'y' => 25, 'width' => 30, 'height' => 3, 'kind' => 'text'],
                ['label' => 'Integrity', 'page' => 1, 'x' => 80, 'y' => 60, 'width' => 3, 'height' => 2, 'kind' => 'tick'],
            ]])]],
        ])]);

        $this->switchTo($this->userWithRole(Role::SuperAdmin));
        $this->withoutMiddleware(PreventRequestForgery::class);
        $this->post(route('admin.form-templates.store'), [
            'form_key' => FormCatalog::KJSEA, 'source' => 'KNEC', 'source_date' => '2026-01-15',
            'pages' => [UploadedFile::fake()->image('page-1.png', 1240, 1754)],
        ], ['Accept' => 'application/json'])->assertOk();
        $template = FormTemplate::query()->sole();

        $this->app['env'] = 'production';
        $this->postJson(route('admin.form-templates.detect', $template))->assertOk();
        $this->app['env'] = 'testing';
        $this->assertCount(3, $template->fresh()->fields);
        Http::assertSent(fn ($request) => ! str_contains(json_encode($request->data()), 'Amani'));

        $fields = array_map(fn ($field) => [...$field, 'source' => null], $template->fresh()->fields);
        $this->putJson(route('admin.form-templates.map', $template), ['fields' => $fields, 'activate' => '1'])->assertJsonValidationErrors('fields');
        $fields[0]['source'] = 'data.learner.full_name';
        $fields[1]['source'] = 'data.learner.upi';
        $fields[2]['source'] = 'tick.values.integrity';
        $this->putJson(route('admin.form-templates.map', $template), ['fields' => $fields, 'activate' => '1'])->assertOk();
        $this->assertSame(FormTemplate::ACTIVE, $template->fresh()->status);

        $this->switchTo($teacher);
        $this->get(route('forms.index'))->assertSee(__('forms.template_official', ['source' => 'KNEC', 'date' => '15 Jan 2026']))->assertSee(__('forms.template_teos'));
        $this->putJson(route('forms.document.update', $document), ['ticks' => ['values' => ['integrity']]])->assertOk();
        $this->get(route('forms.document.print', $document))->assertOk()
            ->assertSee(route('forms.template-page', [$template, 1]))
            ->assertSee('Amani Otieno')
            ->assertSee('DEMO-UPI-001')
            ->assertSee('✓');
        $this->get(route('forms.template-page', [$template, 1]))->assertOk();
        $this->get(route('forms.template-page', [$template, 2]))->assertNotFound();
    }

    public function test_only_the_super_admin_manages_templates(): void
    {
        $this->signInAsTeacher();
        $this->get(route('admin.form-templates.index'))->assertForbidden();
    }
}
