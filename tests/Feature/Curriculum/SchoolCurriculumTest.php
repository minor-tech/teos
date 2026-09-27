<?php

// tests/Feature/Curriculum/SchoolCurriculumTest.php

namespace Tests\Feature\Curriculum;

use App\Actions\Admin\MergeSchools;
use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\LearningArea;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Strand;
use App\Models\SubStrand;
use App\Models\TeachingAssignment;
use App\Models\User;
use App\Support\CurrentSchool;
use App\Support\Curriculum\CurriculumSheet;
use App\Support\Curriculum\SimpleXlsx;
use Illuminate\Http\UploadedFile;
use Illuminate\Testing\TestResponse;
use Tests\Support\CreatesPendingSignups;
use Tests\TestCase;

/**
 * Teachers build their school's curriculum. All names here are made up ("Test Area").
 */
class SchoolCurriculumTest extends TestCase
{
    use CreatesPendingSignups;

    private function switchTo(User $user): User
    {
        $this->app['auth']->forgetGuards();
        $this->flushSession();

        return $this->signIn($user->fresh());
    }

    private function quickAdd(string $name, int $grade = 7): TestResponse
    {
        return $this->postJson('/curriculum', ['grade' => $grade, 'name' => $name]);
    }

    private function area(string $name, int $grade = 7): LearningArea
    {
        return LearningArea::acrossSchools()
            ->where('school_id', auth()->user()->school_id)
            ->where('grade', $grade)
            ->where('name', $name)
            ->sole();
    }

    /**
     * @param  list<list<string|int|float>>  $rows  data rows (the header is added)
     */
    private function xlsx(array $rows, string $name = 'curriculum.xlsx'): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'teos-upload-').'.xlsx';
        SimpleXlsx::write($path, [CurriculumSheet::COLUMNS, ...$rows]);
        $this->beforeApplicationDestroyed(fn () => @unlink($path));

        return new UploadedFile($path, $name, null, null, true);
    }

    private function sampleRows(): array
    {
        return [
            [7, 'Test Area', 1, 'Test Strand One', 1.1, 'Test Sub One'],
            ['7', 'Test Area', '1.0', 'Test Strand One', '1.2', 'Test Sub Two'],
            ['7', 'Test Area', '2.0', 'Test Strand Two', '', ''],
            ['8', 'Other Test Area', '1.0', 'Other Strand', '1.1', 'Other Sub'],
        ];
    }

    // --- Quick add and sharing ----------------------------------------------------------------

    public function test_a_teacher_quick_adds_a_learning_area_without_strands(): void
    {
        $teacher = $this->signInAsTeacher();

        $this->get('/curriculum')->assertOk()->assertSee(__('curriculum.school_empty', ['grade' => 'Grade 7']));
        $this->quickAdd('Test Area')->assertOk()->assertJson(['message' => __('curriculum.area_added', ['name' => 'Test Area'])]);

        $area = $this->area('Test Area');
        $this->assertSame($teacher->id, $area->created_by);
        $this->assertSame(0, $area->strands()->count());
        $this->get('/curriculum')->assertSee('Test Area')->assertSee(__('curriculum.added_by', ['name' => $teacher->name]));
        $this->assertSame(1, AuditLog::query()->where('action', 'curriculum.area_added')->count());
    }

    public function test_colleagues_share_one_list_and_names_are_matched_ignoring_case_per_grade(): void
    {
        $school = School::factory()->create();
        $this->signInAsTeacher($school);
        $this->quickAdd('Test Area')->assertOk();

        $this->switchTo($this->userWithRole(Role::Teacher, ['school_id' => $school->id]));

        $this->get('/curriculum')->assertSee('Test Area');
        $this->quickAdd('  test AREA ')->assertOk()->assertJson(['message' => __('curriculum.area_exists', ['name' => 'Test Area'])]);
        $this->assertSame(1, LearningArea::acrossSchools()->where('grade', 7)->count());

        // Another grade is another learning area.
        $this->quickAdd('Test Area', 8)->assertOk();
        $this->assertSame(2, LearningArea::acrossSchools()->count());

        // And colleagues can use it in their own classes.
        $this->postJson('/classes', ['grade' => 7, 'stream' => 'East', 'year' => 2026])->assertOk();
        $class = SchoolClass::acrossSchools()->latest('id')->firstOrFail();
        $this->postJson('/assignments', ['class_id' => $class->id, 'learning_area_ids' => [$this->area('Test Area')->id]])->assertOk();
    }

    public function test_another_schools_curriculum_is_invisible(): void
    {
        $this->signInAsTeacher();
        $this->quickAdd('Test Area')->assertOk();
        $area = $this->area('Test Area');

        $this->switchTo($this->userWithRole(Role::Teacher));

        $this->get('/curriculum')->assertDontSee('Test Area');
        $this->get(route('curriculum.show', $area))->assertNotFound();
        $this->postJson(route('curriculum.items.store', $area), ['number' => '1.0', 'name' => 'X'])->assertNotFound();
    }

    public function test_the_super_admin_has_no_school_curriculum_pages(): void
    {
        $this->signInAsSuperAdmin();

        $this->get('/curriculum')->assertForbidden();
        $this->get('/curriculum/upload')->assertForbidden();
    }

    // --- Template and upload ------------------------------------------------------------------

    public function test_the_template_downloads_as_an_excel_file_with_the_columns(): void
    {
        $this->signInAsTeacher();

        $response = $this->get('/curriculum/template')->assertOk()->assertDownload('teos-curriculum-template.xlsx');

        $this->assertSame([1 => CurriculumSheet::COLUMNS], SimpleXlsx::read($response->baseResponse->getFile()->getPathname()));
    }

    public function test_an_xlsx_upload_is_previewed_and_saved_only_on_confirm(): void
    {
        $teacher = $this->signInAsTeacher();

        $this->post('/curriculum/upload', ['file' => $this->xlsx([
            ...$this->sampleRows(),
            ['12', 'Bad Grade Area', '1.0', 'Strand', '', ''],
            ['7', 'Test Area', 'x', 'Strand', '1.1', ''],
        ])])->assertRedirect(route('curriculum.upload'));

        $this->assertSame(0, LearningArea::acrossSchools()->count());

        $this->get('/curriculum/upload')->assertOk()
            ->assertSee('data-teos-bad-row="6"', false)
            ->assertSee('data-teos-bad-row="7"', false)
            ->assertSee(__('curriculum.import.bad_grade'))
            ->assertSee(__('curriculum.import.sub_strand_pair'))
            ->assertSee(trans_choice('curriculum.upload.bad_rows', 2, ['count' => 2]))
            ->assertSee(__('curriculum.upload.adds', ['strands' => 2, 'sub_strands' => 2]))
            ->assertSee(trans_choice('curriculum.upload.confirm', 4, ['count' => 4]));
        $this->assertSame(0, LearningArea::acrossSchools()->count());

        $this->postJson('/curriculum/upload/confirm')->assertOk()
            ->assertJson(['message' => __('curriculum.upload.saved', ['areas' => 2, 'strands' => 3, 'sub_strands' => 3])]);

        $area = $this->area('Test Area');
        // Excel's number 1 becomes strand "1.0"; 1.1 stays "1.1".
        $this->assertSame(['1.0', '2.0'], $area->strands()->pluck('number')->all());
        $this->assertSame(['1.1', '1.2'], Strand::query()->where('learning_area_id', $area->id)->where('number', '1.0')->sole()->subStrands()->pluck('number')->all());
        $this->assertSame([$teacher->id], Strand::query()->pluck('created_by')->unique()->values()->all());
        $this->assertNull(session('curriculum_upload'));
        $this->assertSame(1, AuditLog::query()->where('action', 'curriculum.uploaded')->count());
    }

    public function test_a_csv_upload_works_and_only_missing_strands_are_added(): void
    {
        $this->signInAsTeacher();
        $this->quickAdd('Test Area')->assertOk();
        $area = $this->area('Test Area');
        $this->postJson(route('curriculum.items.store', $area), ['number' => '1.0', 'name' => 'Kept Name'])->assertOk();

        $csv = implode("\n", [
            implode(',', CurriculumSheet::COLUMNS),
            '7,TEST AREA,1.0,Different Name,1.1,Test Sub One',
            '7,Test Area,3.0,Test Strand Three,,',
        ]);
        $this->post('/curriculum/upload', ['file' => UploadedFile::fake()->createWithContent('curriculum.csv', $csv)])->assertRedirect();

        $this->get('/curriculum/upload')->assertSee(__('curriculum.upload.adds', ['strands' => 1, 'sub_strands' => 1]));
        $this->postJson('/curriculum/upload/confirm')->assertOk();

        $this->assertSame(1, LearningArea::acrossSchools()->count());
        $this->assertSame('Kept Name', Strand::query()->where('number', '1.0')->sole()->name);
        $this->assertSame(['1.0', '3.0'], $area->strands()->pluck('number')->all());
        $this->assertSame(1, SubStrand::query()->count());

        // The same file again adds nothing.
        $this->post('/curriculum/upload', ['file' => UploadedFile::fake()->createWithContent('curriculum.csv', $csv)]);
        $this->get('/curriculum/upload')->assertSee(__('curriculum.upload.nothing_new'));
        $this->postJson('/curriculum/upload/confirm')->assertOk()->assertJson(['message' => __('curriculum.upload.saved', ['areas' => 0, 'strands' => 0, 'sub_strands' => 0])]);
    }

    public function test_wrong_files_are_refused_before_anything_is_kept(): void
    {
        $this->signInAsTeacher();

        $this->post('/curriculum/upload', ['file' => UploadedFile::fake()->createWithContent('notes.txt', 'hello')])->assertSessionHasErrors(['file' => __('curriculum.upload.wrong_type')]);
        $this->post('/curriculum/upload', ['file' => UploadedFile::fake()->createWithContent('bad.csv', "grade,area\n7,X")])
            ->assertSessionHasErrors(['file' => __('curriculum.import.bad_header', ['columns' => implode(',', CurriculumSheet::COLUMNS)])]);
        $this->post('/curriculum/upload', ['file' => UploadedFile::fake()->createWithContent('broken.xlsx', 'not a zip')])->assertSessionHasErrors(['file' => __('curriculum.upload.unreadable')]);

        $this->assertNull(session('curriculum_upload'));
        $this->postJson('/curriculum/upload/confirm')->assertJsonValidationErrors(['file' => __('curriculum.upload.expired')]);
    }

    public function test_an_upload_can_be_cleared(): void
    {
        $this->signInAsTeacher();
        $this->post('/curriculum/upload', ['file' => $this->xlsx($this->sampleRows())]);

        $this->deleteJson('/curriculum/upload')->assertOk();

        $this->assertNull(session('curriculum_upload'));
        $this->assertSame(0, LearningArea::acrossSchools()->count());
    }

    // --- Editing and deleting -----------------------------------------------------------------

    public function test_only_the_creator_edits_or_deletes_in_a_teacher_mode_school_but_colleagues_can_add(): void
    {
        $school = School::factory()->create();
        $this->signInAsTeacher($school);
        $this->quickAdd('Test Area')->assertOk();
        $area = $this->area('Test Area');
        $this->postJson(route('curriculum.items.store', $area), ['number' => '1', 'name' => 'Mine'])->assertOk();
        $mine = Strand::query()->sole();
        $this->assertSame('1.0', $mine->number);

        $colleague = $this->switchTo($this->userWithRole(Role::Teacher, ['school_id' => $school->id]));

        $this->get(route('curriculum.show', $area))->assertOk()->assertDontSee('edit=strand-'.$mine->id, false);
        $this->get(route('curriculum.show', [$area, 'edit' => 'area']))->assertForbidden();
        $this->putJson(route('curriculum.items.update', $area), ['item' => 'area', 'name' => 'Renamed'])->assertForbidden();
        $this->deleteJson(route('curriculum.items.destroy', $area), ['item' => 'strand-'.$mine->id])->assertForbidden();

        // Adding is open to everyone at the school; the colleague owns what they add.
        $this->postJson(route('curriculum.items.store', $area), ['strand_id' => $mine->id, 'number' => '1.1', 'name' => 'Theirs'])->assertOk();
        $theirs = SubStrand::query()->sole();
        $this->assertSame($colleague->id, $theirs->created_by);
        $this->putJson(route('curriculum.items.update', $area), ['item' => 'sub-'.$theirs->id, 'number' => '1.1', 'name' => 'Theirs Fixed'])->assertOk();
        $this->assertSame('Theirs Fixed', $theirs->fresh()->name);
    }

    public function test_the_creator_renames_and_deletes_their_entries(): void
    {
        $this->signInAsTeacher();
        $this->quickAdd('Test Area')->assertOk();
        $area = $this->area('Test Area');
        $this->quickAdd('Other Area')->assertOk();
        $this->postJson(route('curriculum.items.store', $area), ['number' => '1.0', 'name' => 'Strand'])->assertOk();
        $strand = Strand::query()->sole();

        $this->putJson(route('curriculum.items.update', $area), ['item' => 'area', 'name' => 'other area'])->assertJsonValidationErrors(['name' => __('curriculum.area_taken')]);
        $this->putJson(route('curriculum.items.update', $area), ['item' => 'area', 'name' => 'Test Area Fixed'])->assertOk();
        $this->assertSame('Test Area Fixed', $area->fresh()->name);

        $this->deleteJson(route('curriculum.items.destroy', $area), ['item' => 'strand-'.$strand->id])->assertOk();
        $this->assertSame(0, Strand::query()->count());

        $this->deleteJson(route('curriculum.items.destroy', $area), ['item' => 'area'])->assertOk()->assertJson(['redirect' => route('curriculum.index', ['grade' => 7])]);
        $this->assertSame(1, LearningArea::acrossSchools()->count());
        $this->assertSame(2, AuditLog::query()->where('action', 'curriculum.deleted')->count());
    }

    public function test_a_learning_area_used_in_teaching_assignments_cannot_be_deleted(): void
    {
        $this->signInAsTeacher();
        $this->quickAdd('Test Area')->assertOk();
        $area = $this->area('Test Area');
        $this->postJson('/classes', ['grade' => 7, 'stream' => 'East', 'year' => 2026])->assertOk();
        $this->postJson('/assignments', ['class_id' => SchoolClass::acrossSchools()->value('id'), 'learning_area_ids' => [$area->id]])->assertOk();

        $this->deleteJson(route('curriculum.items.destroy', $area), ['item' => 'area'])->assertJsonValidationErrors(['item' => __('curriculum.in_use')]);
        $this->assertSame(1, LearningArea::acrossSchools()->count());

        TeachingAssignment::acrossSchools()->delete();
        $this->deleteJson(route('curriculum.items.destroy', $area), ['item' => 'area'])->assertOk();
    }

    public function test_a_teacher_cannot_delete_their_area_with_a_colleagues_strands_but_a_school_admin_can(): void
    {
        $school = School::factory()->claimed()->create();
        $amina = $this->signInAsTeacher($school);
        $this->quickAdd('Test Area')->assertOk();
        $area = $this->area('Test Area');

        $this->switchTo($this->userWithRole(Role::Teacher, ['school_id' => $school->id]));
        $this->postJson(route('curriculum.items.store', $area), ['number' => '1.0', 'name' => 'Colleague Strand'])->assertOk();

        $this->switchTo($amina);
        $this->deleteJson(route('curriculum.items.destroy', $area), ['item' => 'area'])->assertJsonValidationErrors(['item' => __('curriculum.has_others')]);

        // The school admin of a claimed school can edit and delete anything on the list.
        $this->switchTo($this->userWithRole(Role::SchoolAdmin, ['school_id' => $school->id]));
        $this->putJson(route('curriculum.items.update', $area), ['item' => 'strand-'.Strand::query()->value('id'), 'number' => '1.0', 'name' => 'Admin Fixed'])->assertOk();
        $this->deleteJson(route('curriculum.items.destroy', $area), ['item' => 'area'])->assertOk();
        $this->assertSame(0, LearningArea::acrossSchools()->count());
        $this->assertSame(0, Strand::query()->count());
    }

    // --- Moving and merging -----------------------------------------------------------------

    public function test_a_workspace_curriculum_comes_along_when_joining_the_real_school(): void
    {
        $this->syncPermissions();
        $this->pendingSignupInSession();
        $this->postJson('/signup/school/own', ['county' => 'Nakuru'])->assertOk();
        $this->quickAdd('Test Area')->assertOk();
        $this->postJson(route('curriculum.items.store', $this->area('Test Area')), ['number' => '1.0', 'name' => 'Test Strand'])->assertOk();
        $real = School::factory()->create(['county' => 'Nakuru']);
        $existing = new LearningArea;
        app(CurrentSchool::class)->runFor($real->id, fn () => $existing->forceFill(['school_id' => $real->id, 'grade' => 7, 'name' => 'TEST AREA'])->save());

        $this->postJson('/school/join', ['school_id' => $real->id])->assertOk();

        // Reused the real school's same-named area and added the missing strand to it.
        $this->assertSame(1, LearningArea::acrossSchools()->where('school_id', $real->id)->count());
        $this->assertSame(['Test Strand'], $existing->strands()->pluck('name')->all());
        $this->get('/curriculum')->assertSee('TEST AREA');
    }

    public function test_merging_schools_merges_learning_areas_by_name_and_repoints_assignments(): void
    {
        $keep = School::factory()->create();
        $duplicate = School::factory()->create();

        $this->signIn($this->userWithRole(Role::Teacher, ['school_id' => $keep->id]));
        $this->quickAdd('Test Area')->assertOk();
        $kept = $this->area('Test Area');

        $this->switchTo($this->userWithRole(Role::Teacher, ['school_id' => $duplicate->id]));
        $this->quickAdd('test area')->assertOk();
        $this->quickAdd('Only Here')->assertOk();
        $dupArea = $this->area('test area');
        $this->postJson(route('curriculum.items.store', $dupArea), ['number' => '1.0', 'name' => 'Dup Strand'])->assertOk();
        $this->postJson('/classes', ['grade' => 7, 'stream' => 'East', 'year' => 2026])->assertOk();
        $this->postJson('/assignments', ['class_id' => SchoolClass::acrossSchools()->latest('id')->value('id'), 'learning_area_ids' => [$dupArea->id]])->assertOk();

        app(MergeSchools::class)->handle($this->userWithRole(Role::SuperAdmin), $duplicate, $keep, 'Duplicate');

        $this->assertEqualsCanonicalizing(['Test Area', 'Only Here'], LearningArea::acrossSchools()->where('school_id', $keep->id)->pluck('name')->all());
        $this->assertSame(0, LearningArea::acrossSchools()->where('school_id', $duplicate->id)->count());
        $this->assertSame(['Dup Strand'], $kept->strands()->pluck('name')->all());
        $this->assertSame($kept->id, TeachingAssignment::acrossSchools()->sole()->learning_area_id);
    }
}
