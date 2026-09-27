<?php

// tests/Feature/Curriculum/CurriculumTest.php

namespace Tests\Feature\Curriculum;

use App\Actions\Curriculum\ImportCurriculum;
use App\Models\AuditLog;
use App\Models\LearningArea;
use App\Models\Strand;
use App\Models\SubStrand;
use Tests\TestCase;

/**
 * The optional central list (super admin). All names here are made up ("Test Area"); the real curriculum comes only from Kelvoh's source.
 */
class CurriculumTest extends TestCase
{
    private const HEADER = 'grade,learning_area,strand_number,strand,sub_strand_number,sub_strand';

    /**
     * @param  list<string>  $lines
     */
    private function csv(array $lines, string $header = self::HEADER): string
    {
        $path = tempnam(sys_get_temp_dir(), 'teos-curriculum-');
        file_put_contents($path, implode("\n", [$header, ...$lines])."\n");
        $this->beforeApplicationDestroyed(fn () => @unlink($path));

        return $path;
    }

    private function sample(): string
    {
        return $this->csv([
            '7,Test Area,1.0,Test Strand One,1.1,Test Sub One',
            '7,Test Area,1.0,Test Strand One,1.2,Test Sub Two',
            '7,Test Area,2.0,Test Strand Two,,',
            '8,Other Test Area,1.0,Other Strand,1.1,Other Sub',
        ]);
    }

    // --- Import -----------------------------------------------------------------------------

    public function test_the_command_loads_the_curriculum_and_writes_an_audit_row(): void
    {
        $this->artisan('teos:import-curriculum', ['file' => $this->sample()])
            ->expectsOutputToContain(__('curriculum.import.done'))
            ->assertSuccessful();

        $area = LearningArea::central()->where('grade', 7)->sole();
        $this->assertSame('Test Area', $area->name);
        $this->assertSame(['1.0', '2.0'], $area->strands()->pluck('number')->all());
        $this->assertSame(['1.1', '1.2'], Strand::query()->where('number', '1.0')->where('learning_area_id', $area->id)->sole()->subStrands()->pluck('number')->all());
        $this->assertSame(2, LearningArea::central()->count());
        $this->assertSame(3, SubStrand::query()->count());
        $this->assertSame(1, AuditLog::query()->where('action', 'curriculum.imported')->count());
    }

    public function test_a_dry_run_saves_nothing(): void
    {
        $this->artisan('teos:import-curriculum', ['file' => $this->sample(), '--dry-run' => true])
            ->expectsOutputToContain(__('curriculum.import.dry_run'))
            ->assertSuccessful();

        $this->assertSame(0, LearningArea::central()->count());
        $this->assertSame(0, AuditLog::query()->count());
    }

    public function test_running_it_again_renames_by_number_and_never_duplicates(): void
    {
        app(ImportCurriculum::class)->handle($this->sample());

        $result = app(ImportCurriculum::class)->handle($this->csv([
            '7,test area,1.0,Test Strand One Renamed,1.1,Test Sub One',
            '7,Test Area,1.0,Test Strand One Renamed,1.3,Test Sub Three',
        ]));

        $this->assertSame([], $result['errors']);
        $this->assertSame(['learning_areas_added' => 0, 'strands_added' => 0, 'strands_renamed' => 1, 'sub_strands_added' => 1, 'sub_strands_renamed' => 0], $result['counts']);
        $this->assertSame(2, LearningArea::central()->count());
        $this->assertSame('Test Strand One Renamed', Strand::query()->where('number', '1.0')->orderBy('id')->first()->name);
        // Entries missing from the second file are kept.
        $this->assertSame(4, SubStrand::query()->count());
    }

    public function test_any_bad_line_means_nothing_is_saved(): void
    {
        $this->artisan('teos:import-curriculum', ['file' => $this->csv([
            '7,Test Area,1.0,Test Strand,1.1,Test Sub',
            '12,Test Area,1.0,Test Strand,,',
            '7,,x,Test Strand,1.2,',
            '7,Test Area,1.0,Different Name,1.3,Test Sub',
        ])])
            ->expectsOutputToContain(__('curriculum.import.failed'))
            ->expectsOutputToContain('Line 3: '.__('curriculum.import.bad_grade'))
            ->expectsOutputToContain('Line 4: '.__('curriculum.import.missing'))
            ->expectsOutputToContain('Line 4: '.__('curriculum.import.bad_number', ['column' => 'strand_number']))
            ->expectsOutputToContain('Line 4: '.__('curriculum.import.sub_strand_pair'))
            ->expectsOutputToContain('Line 5: '.__('curriculum.import.strand_conflict', ['number' => '1.0']))
            ->assertFailed();

        $this->assertSame(0, LearningArea::central()->count());
    }

    public function test_the_header_must_match_the_template_and_a_bom_is_fine(): void
    {
        $this->assertSame(
            [__('curriculum.import.bad_header', ['columns' => self::HEADER])],
            app(ImportCurriculum::class)->handle($this->csv(['7,A,1.0,B,,'], 'grade,area,strand'))['errors'],
        );

        $result = app(ImportCurriculum::class)->handle($this->csv(['7,Test Area,1.0,Test Strand,,'], "\u{FEFF}".self::HEADER));
        $this->assertSame([], $result['errors']);
        $this->assertSame(1, LearningArea::central()->count());
    }

    public function test_a_missing_file_or_the_empty_template_is_reported(): void
    {
        $this->artisan('teos:import-curriculum', ['file' => 'nope.csv'])->assertFailed();

        $this->assertSame([__('curriculum.import.empty')], app(ImportCurriculum::class)->handle(base_path('docs/curriculum-template.csv'))['errors']);
    }

    // --- Console screens ------------------------------------------------------------------------

    public function test_the_super_admin_browses_and_corrects_the_curriculum(): void
    {
        app(ImportCurriculum::class)->handle($this->sample());
        $this->signInAsSuperAdmin();
        $area = LearningArea::central()->where('grade', 7)->sole();
        $strand = Strand::query()->where('learning_area_id', $area->id)->where('number', '1.0')->sole();
        $sub = $strand->subStrands()->where('number', '1.1')->sole();

        $this->get('/admin/curriculum')->assertOk()->assertSee('Test Area')->assertSee('2 strands')->assertDontSee('Other Test Area');
        $this->get('/admin/curriculum?grade=8')->assertOk()->assertSee('Other Test Area');
        $this->get(route('admin.curriculum.show', $area))->assertOk()->assertSee('1.0 Test Strand One')->assertSee('1.2 Test Sub Two');
        $this->get(route('admin.curriculum.show', [$area, 'edit' => 'sub-'.$sub->id]))->assertOk()->assertSee('value="Test Sub One"', false);

        $this->putJson(route('admin.curriculum.items.update', $area), ['item' => 'sub-'.$sub->id, 'number' => '1.1', 'name' => 'Test Sub Fixed'])->assertOk();
        $this->assertSame('Test Sub Fixed', $sub->fresh()->name);

        $this->putJson(route('admin.curriculum.items.update', $area), ['item' => 'strand-'.$strand->id, 'number' => '2.0', 'name' => 'X'])
            ->assertJsonValidationErrors(['number' => __('curriculum.number_taken')]);
        $this->putJson(route('admin.curriculum.items.update', $area), ['item' => 'area', 'name' => 'Test Area Fixed'])->assertOk();
        $this->assertSame('Test Area Fixed', $area->fresh()->name);

        $this->postJson(route('admin.curriculum.items.store', $area), ['number' => '3.0', 'name' => 'Test Strand Three'])->assertOk();
        $this->postJson(route('admin.curriculum.items.store', $area), ['strand_id' => $strand->id, 'number' => '1.3', 'name' => 'Test Sub Three'])->assertOk();
        $this->postJson(route('admin.curriculum.items.store', $area), ['strand_id' => $strand->id, 'number' => '1.3', 'name' => 'Again'])->assertJsonValidationErrors('number');
        $this->postJson('/admin/curriculum', ['grade' => 9, 'name' => 'Test Area Nine'])->assertOk();
        $this->postJson('/admin/curriculum', ['grade' => 9, 'name' => 'test area nine'])->assertJsonValidationErrors(['name' => __('curriculum.area_taken')]);

        $this->assertSame(3, Strand::query()->where('learning_area_id', $area->id)->count());
        $this->assertSame(1, AuditLog::query()->where('action', 'curriculum.renamed')->where('subject_type', $sub->getMorphClass())->where('subject_id', $sub->id)->count());
        $this->assertSame(1, AuditLog::query()->where('action', 'curriculum.area_added')->count());
    }

    public function test_entries_of_another_learning_area_cannot_be_edited_through_this_one(): void
    {
        app(ImportCurriculum::class)->handle($this->sample());
        $this->signInAsSuperAdmin();
        [$seven, $eight] = LearningArea::central()->orderBy('grade')->get()->all();
        $otherStrand = Strand::query()->where('learning_area_id', $eight->id)->sole();

        $this->putJson(route('admin.curriculum.items.update', $seven), ['item' => 'strand-'.$otherStrand->id, 'number' => '1.0', 'name' => 'Hijack'])
            ->assertJsonValidationErrors(['name' => __('curriculum.item_invalid')]);
        $this->postJson(route('admin.curriculum.items.store', $seven), ['strand_id' => $otherStrand->id, 'number' => '1.9', 'name' => 'Hijack'])
            ->assertJsonValidationErrors('strand_id');
        $this->assertSame('Other Strand', $otherStrand->fresh()->name);
    }

    public function test_only_the_super_admin_has_the_curriculum_screens(): void
    {
        $this->signInAsSchoolAdmin();
        $this->get('/admin/curriculum')->assertForbidden();
        $this->postJson('/admin/curriculum', ['grade' => 7, 'name' => 'X'])->assertForbidden();

        $this->app['auth']->forgetGuards();
        $this->flushSession();
        $this->signInAsTeacher();
        $this->get('/admin/curriculum')->assertForbidden();
    }
}
