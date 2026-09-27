<?php

// tests/Feature/Knec/KnecDocumentsTest.php

namespace Tests\Feature\Knec;

use App\Enums\Role;
use App\Models\KnecDocument;
use App\Models\SbaScheduleEntry;
use App\Models\User;
use App\Support\Knec\KnecLibrary;
use App\Support\Knec\OfficialDocuments;
use App\Support\Navigation;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class KnecDocumentsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
    }

    private function pdf(string $name = 'circular.pdf'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, "%PDF-1.4\n1 0 obj << /Type /Page >> endobj\ntrailer << >>\n%%EOF\n");
    }

    /**
     * @param  array<string, mixed>  $input
     */
    private function upload(array $input = []): KnecDocument
    {
        $this->post(route('admin.knec-documents.store'), [
            'title' => 'SAMPLE circular', 'reference' => 'SAMPLE/REF/1', 'issued_on' => '2024-03-06', 'type' => 'circular',
            'grades' => [4, 5], 'source_url' => 'https://www.knec.ac.ke/sample', 'file' => $this->pdf(), ...$input,
        ], ['Accept' => 'application/json'])->assertOk();

        return KnecDocument::query()->latest('id')->firstOrFail();
    }

    private function teacherOfGrade(int $grade): User
    {
        $teacher = $this->userWithRole(Role::Teacher);
        $teacher->school->forceFill(['grades' => [3, 4, 5, 7, 8, 9]])->save();
        $this->app['auth']->forgetGuards();
        $this->signIn($teacher);
        $this->postJson('/classes', ['grade' => $grade, 'year' => now()->year])->assertOk();

        return $teacher->fresh();
    }

    public function test_the_super_admin_uploads_a_document_with_its_details(): void
    {
        $this->signInAsSuperAdmin();
        $this->get(route('admin.knec-documents.create'))->assertOk();

        $document = $this->upload();

        $this->assertSame(['SAMPLE circular', 'KNEC', 'SAMPLE/REF/1', '2024-03-06', 'circular'], [$document->title, $document->issuer, $document->reference, $document->issued_on->toDateString(), $document->type->value]);
        $this->assertSame([4, 5], array_map(fn ($grade) => $grade->value, $document->grades()));
        Storage::disk('local')->assertExists($document->file_path);
        $this->assertStringStartsWith('knec-documents/', $document->file_path);

        $this->get(route('admin.knec-documents.show', $document))->assertOk()->assertSee('SAMPLE/REF/1')->assertSee(__('knec.extract.button'));
        $this->get(route('admin.knec-documents.file', $document))->assertOk()->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_only_pdfs_are_accepted_and_details_are_checked(): void
    {
        $this->signInAsSuperAdmin();

        $this->postJson(route('admin.knec-documents.store'), [
            'title' => '', 'issued_on' => now()->addDay()->toDateString(), 'type' => 'poster', 'grades' => [12],
            'source_url' => 'not a link', 'file' => UploadedFile::fake()->createWithContent('notes.txt', 'hello'),
        ])->assertJsonValidationErrors(['title', 'issued_on', 'type', 'grades.0', 'source_url', 'file']);

        $this->assertSame(0, KnecDocument::query()->count());
    }

    public function test_only_the_super_admin_manages_documents(): void
    {
        $this->signInAsTeacher();

        $this->get(route('admin.knec-documents.index'))->assertForbidden();
        $this->post(route('admin.knec-documents.store'), ['title' => 'X', 'file' => $this->pdf()])->assertForbidden();
    }

    public function test_teachers_only_see_documents_for_their_grades(): void
    {
        $this->signInAsSuperAdmin();
        $forFour = $this->upload(['title' => 'SAMPLE Grade 4 tool', 'grades' => [4]]);
        $forNine = $this->upload(['title' => 'SAMPLE Grade 9 guideline', 'grades' => [9], 'type' => 'guideline']);
        $forAll = $this->upload(['title' => 'SAMPLE for every grade', 'grades' => [], 'type' => 'framework']);

        $this->teacherOfGrade(4);

        $this->get(route('knec-documents.index'))->assertOk()
            ->assertSee('SAMPLE Grade 4 tool')->assertSee('SAMPLE for every grade')->assertDontSee('SAMPLE Grade 9 guideline');
        $this->get(route('knec-documents.show', $forFour))->assertOk()->assertSee('type="application/pdf"', false);
        $this->get(route('knec-documents.show', $forAll))->assertOk();
        $this->get(route('knec-documents.show', $forNine))->assertNotFound();
        $this->get(route('knec-documents.file', $forNine))->assertNotFound();

        $this->get(route('knec-documents.file', $forFour))->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringContainsString('attachment', (string) $this->get(route('knec-documents.file', ['document' => $forFour, 'download' => 1]))->headers->get('Content-Disposition'));
    }

    public function test_the_list_is_newest_first_with_a_new_badge_since_the_last_visit(): void
    {
        $this->signInAsSuperAdmin();
        $old = $this->upload(['title' => 'SAMPLE older', 'issued_on' => '2023-01-10', 'grades' => []]);
        $newer = $this->upload(['title' => 'SAMPLE newer', 'issued_on' => '2024-01-10', 'grades' => []]);
        KnecDocument::query()->whereKey($old->id)->update(['created_at' => now()->subDays(60)]);

        $teacher = $this->teacherOfGrade(7);
        $this->assertSame(1, KnecLibrary::newCount($teacher));

        $this->get(route('knec-documents.index'))->assertOk()
            ->assertSeeInOrder(['SAMPLE newer', __('knec.new'), 'SAMPLE older']);
        $this->assertNotNull($teacher->fresh()->knec_documents_seen_at);
        $this->assertSame(0, KnecLibrary::newCount($teacher->fresh()));

        // Visited: nothing is new until another document arrives.
        $this->travel(1)->minutes();
        $this->get(route('knec-documents.index'))->assertDontSee('>'.__('knec.new').'<', false);

        $this->travel(1)->minutes();
        $this->app['auth']->forgetGuards();
        $this->signInAsSuperAdmin();
        $this->upload(['title' => 'SAMPLE newest', 'grades' => []]);
        $this->assertSame(1, KnecLibrary::newCount($teacher->fresh()));
        $this->assertSame(1, collect(Navigation::sections($teacher->fresh())[0]['items'])->flatMap(fn ($item) => [$item, ...$item['children']])->firstWhere('label', __('knec.nav'))['count']);
    }

    public function test_the_first_two_documents_and_the_2024_schedule_load_once(): void
    {
        $this->artisan('teos:knec-documents', ['--load' => true])->assertSuccessful();
        $this->artisan('teos:knec-documents', ['--load' => true])->expectsOutputToContain('Added 0 documents and 0 SBA schedule entries.');

        $this->assertSame(2, KnecDocument::query()->count());
        $circular = KnecDocument::query()->where('reference', OfficialDocuments::CIRCULAR_2024)->sole();
        $this->assertSame(['Administration of the year 2024 Competency Based Assessments', '2024-03-06', 'circular'], [$circular->title, $circular->issued_on->toDateString(), $circular->type->value]);
        $this->assertSame([3, 4, 5], array_map(fn ($grade) => $grade->value, $circular->grades()));

        $framework = KnecDocument::query()->where('type', 'framework')->sole();
        $this->assertSame([-1, 0, 1, 2, 3], array_map(fn ($grade) => $grade->value, $framework->grades()));

        $entries = SbaScheduleEntry::query()->where('knec_document_id', $circular->id)->orderBy('id')->get();
        $this->assertSame(
            [
                ['12.1', 3, [3], 'integrated', [], '2024-06-03', '2024-07-31'],
                ['12.2', 3, [4], 'project', ['Agriculture & Nutrition'], '2024-05-02', '2024-07-31'],
                ['12.2', 3, [4], 'project', ['Creative Arts & Sports', 'Science & Technology'], '2024-07-01', '2024-07-31'],
                ['12.3', 3, [5], 'project', ['Agriculture & Nutrition'], '2024-05-02', '2024-07-31'],
                ['12.3', 3, [5], 'project', ['Creative Arts & Sports', 'Social Studies', 'Science & Technology'], '2024-07-01', '2024-07-31'],
                ['12.4', 3, [], 'project', ['Communication, Social and Literacy Skills', 'Daily Living Skills and Religious Education', 'Sensory Motor Integration', 'Creative Activities', 'Numeracy Activities', 'Environmental Activities', 'Psychomotor Activities'], '2024-07-01', '2024-07-31'],
                ['12.5', 3, [3], 'written_test', ['Mathematics Activities', 'English Activities'], '2024-09-30', '2024-10-24'],
                ['12.6', 3, [], 'project', ['Activities of Daily Living', 'Communication, Social and Pre-Literacy Skills'], '2024-09-30', '2024-10-24'],
                ['12.7', 4, [4, 5], 'written_test', ['Mathematics', 'English', 'Kiswahili', 'Kenyan Sign Language', 'Agriculture & Nutrition', 'Science & Technology', 'Social Studies', 'Religious Education (CRE/IRE/HRE)', 'Creative Arts'], '2024-09-30', '2024-10-24'],
            ],
            $entries->map(fn (SbaScheduleEntry $entry) => [$entry->section, $entry->page, $entry->grades, $entry->tool_type->value, $entry->learning_areas, $entry->opens_on->toDateString(), $entry->upload_by->toDateString()])->all(),
        );
        $this->assertSame(['Regular Learners', 'Hearing Impairment', 'Visual Impairment', 'Physical Disabilities', 'SNE Foundation Level'], $entries[0]->learner_variants);
        $this->assertTrue($entries->every(fn (SbaScheduleEntry $entry) => $entry->isPast()));

        // A teacher of Grade 4 sees the circular, its schedule marked Closed, and the page links.
        $this->teacherOfGrade(4);
        $this->get(route('knec-documents.show', $circular))->assertOk()
            ->assertSee(__('knec.closed'))
            ->assertSee(route('knec-documents.show', $circular).'?page=4', false);
    }
}
