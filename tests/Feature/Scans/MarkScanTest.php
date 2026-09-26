<?php

// tests/Feature/Scans/MarkScanTest.php

namespace Tests\Feature\Scans;

use App\Enums\Role;
use App\Enums\ScanStatus;
use App\Models\Assessment;
use App\Models\AssessmentMark;
use App\Models\Learner;
use App\Models\LearningArea;
use App\Models\Scan;
use App\Models\SchoolClass;
use App\Support\Curriculum\SimpleXlsx;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * Marks from paper: mark sheet photos, script covers, mark list files. AI is always faked.
 */
class MarkScanTest extends TestCase
{
    private const ANTHROPIC = 'https://api.anthropic.com/v1/messages';

    private const NVIDIA = 'https://integrate.api.nvidia.com/v1/chat/completions';

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->travelTo(Carbon::parse('2026-09-28 10:00'));
        config([
            'teos.ai.providers.anthropic.api_key' => 'test-key',
            'teos.ai.providers.nvidia.api_key' => 'nvapi-test',
        ]);
    }

    /**
     * A marks assessment out of 50 for a class of the signed-in teacher's own, with the given learners.
     *
     * @return array{Assessment, list<Learner>}
     */
    private function assessment(int $learnerCount = 3): array
    {
        $teacher = $this->signInAsTeacher();
        $this->postJson('/classes', ['grade' => 7, 'stream' => 'East', 'year' => 2026])->assertOk();
        $class = SchoolClass::acrossSchools()->sole();
        $area = (new LearningArea)->forceFill(['school_id' => $teacher->school_id, 'grade' => 7, 'name' => 'Test Area']);
        $area->save();
        $this->postJson('/assignments', ['class_id' => $class->id, 'learning_area_ids' => [$area->id]])->assertOk();

        $names = [['Amani', 'Otieno'], ['Brian', 'Kiprop'], ['Chebet', 'Wanjiru']];
        $learners = [];
        for ($n = 1; $n <= $learnerCount; $n++) {
            [$first, $last] = $names[$n - 1] ?? ['Learner'.$n, 'Test'.$n];
            $this->postJson('/learners', ['class_id' => $class->id, 'admission_number' => sprintf('%04d', $n), 'first_name' => $first, 'last_name' => $last, 'gender' => 'male'])->assertOk();
            $learners[] = Learner::acrossSchools()->latest('id')->firstOrFail();
        }

        $this->postJson(route('assessments.store'), ['subject' => $class->id.'-'.$area->id, 'name' => 'CAT 1', 'type' => 'cat', 'assessed_on' => '2026-09-28', 'scoring' => 'marks', 'out_of' => 50])->assertOk();

        return [Assessment::acrossSchools()->sole(), $learners];
    }

    private function photo(): UploadedFile
    {
        $copy = tempnam(sys_get_temp_dir(), 'teos').'.jpg';
        copy(base_path('tests/Fixtures/scans/class-list-typed.jpg'), $copy);

        return new UploadedFile($copy, 'marks.jpg', 'image/jpeg', null, true);
    }

    private function scan(Assessment $assessment, string $kind, int $photos = 1): TestResponse
    {
        return $this->post(route('scans.store'), [
            'kind' => $kind, 'assessment_id' => $assessment->id, 'photos' => array_map(fn () => $this->photo(), range(1, $photos)),
        ], ['Accept' => 'application/json']);
    }

    private function claude(array $learners): array
    {
        return [
            'type' => 'message', 'model' => 'claude-sonnet-5', 'stop_reason' => 'end_turn', 'usage' => ['input_tokens' => 900, 'output_tokens' => 200],
            'content' => [['type' => 'text', 'text' => json_encode(['learners' => $learners, 'note' => ''])]],
        ];
    }

    private function row(string $adm, string $name, string $mark, bool $unsure = false): array
    {
        return ['admission_number' => $adm, 'name' => $name, 'mark' => $mark, 'unsure' => $unsure];
    }

    /**
     * @return array<int, float|null>
     */
    private function savedMarks(): array
    {
        return AssessmentMark::query()->orderBy('learner_id')->get()->mapWithKeys(fn ($mark) => [$mark->learner_id => $mark->mark !== null ? (float) $mark->mark : null])->all();
    }

    public function test_a_mark_sheet_photo_fills_the_marks_after_one_review(): void
    {
        config(['teos.ai.provider' => 'anthropic']);
        [$assessment, [$amani, $brian, $chebet]] = $this->assessment();
        $this->putJson(route('assessments.marks.update', $assessment), ['marks' => [$chebet->id => '30']])->assertOk();

        Http::fake([self::ANTHROPIC => Http::response($this->claude([
            $this->row('1', 'Amani Otieno', '45'),               // number without leading zeros
            $this->row('', 'KIPROP Brian', '4', unsure: true),   // by name; 4 or 9?
            $this->row('0099', 'Someone Else', '12'),            // nobody in the class
        ]))]);

        $this->get(route('assessments.fill', $assessment))->assertOk()->assertSee(__('assessments.fill.mark_sheet'));
        $this->get(route('scans.create', ['kind' => 'mark_sheet', 'assessment' => $assessment->id]))->assertOk()->assertSee(__('scans.into_assessment', ['name' => 'CAT 1', 'subject' => 'Grade 7 East · Test Area', 'out_of' => 50]));
        $this->scan($assessment, 'mark_sheet')->assertOk();

        $scan = Scan::acrossSchools()->sole();
        $this->assertSame([ScanStatus::Ready, 'anthropic'], [$scan->status, $scan->provider]);
        Http::assertSent(fn (Request $request) => str_contains($request->data()['messages'][0]['content'][1]['text'], 'Marks are out of 50'));

        // Every learner of the class; Chebet (not on the sheet) keeps 30, highlighted; the stranger is listed.
        $this->get(route('scans.show', $scan))->assertOk()
            ->assertSee('value="45"', false)
            ->assertSee('value="30"', false)
            ->assertSee('Someone Else')
            ->assertSee(trans_choice('scans.doubtful_rows', 2, ['count' => 2]));

        $rows = [
            ['learner_id' => $brian->id, 'mark' => '9', 'include' => '1'],
            ['learner_id' => $amani->id, 'mark' => '60', 'include' => '1'],
            ['learner_id' => $chebet->id, 'mark' => '30', 'include' => '1'],
        ];
        $this->postJson(route('scans.confirm', $scan), ['rows' => $rows])->assertStatus(422)->assertJsonValidationErrors('rows.1.mark');

        $rows[1]['mark'] = '45';
        $this->postJson(route('scans.confirm', $scan), ['rows' => $rows])->assertOk()->assertJson(['redirect' => route('assessments.results', $assessment)]);

        $this->assertSame([$amani->id => 45.0, $brian->id => 9.0, $chebet->id => 30.0], $this->savedMarks());
        // The accuracy log: 2 marks read (Amani, Brian), 1 changed by the teacher (Brian 4 → 9).
        $this->assertSame([2, 1], [$scan->fresh()->fields_read, $scan->fresh()->fields_corrected]);
    }

    public function test_script_covers_are_read_one_per_photo_and_absent_is_understood(): void
    {
        [$assessment, [$amani, $brian, $chebet]] = $this->assessment(); // NVIDIA: one photo per call
        Http::fakeSequence(self::NVIDIA)
            ->push($this->chat([$this->row('0001', 'Amani Otieno', '38/50')]))
            ->push($this->chat([$this->row('0002', 'Brian Kiprop', 'ABS')]))
            ->push($this->chat([$this->row('0003', 'Chebet Wanjiru', '41.5')]));

        $this->scan($assessment, 'script_cover', photos: 3)->assertOk();
        Http::assertSentCount(3);
        $scan = Scan::acrossSchools()->sole();

        $this->get(route('scans.show', $scan))->assertOk()->assertSee('value="38"', false)->assertSee('value="ABS"', false);
        $this->postJson(route('scans.confirm', $scan), ['rows' => [
            ['learner_id' => $brian->id, 'mark' => 'ABS', 'include' => '1'],
            ['learner_id' => $amani->id, 'mark' => '38', 'include' => '1'],
            ['learner_id' => $chebet->id, 'mark' => '41.5', 'include' => '1'],
        ]])->assertOk();

        $this->assertSame([$amani->id => 38.0, $brian->id => null, $chebet->id => 41.5], $this->savedMarks());
        $this->assertTrue(AssessmentMark::query()->where('learner_id', $brian->id)->sole()->absent);
        $this->assertSame(0, $scan->fresh()->fields_corrected);
    }

    public function test_a_class_of_45_marks_loads_from_an_excel_list_in_one_review(): void
    {
        [$assessment, $learners] = $this->assessment(45);
        $sheet = [['Adm No', 'Name', 'CAT 1']];
        foreach ($learners as $index => $learner) {
            $sheet[] = [$learner->admission_number, $learner->full_name, (string) (20 + $index % 30)];
        }
        $path = tempnam(sys_get_temp_dir(), 'teos').'.xlsx';
        SimpleXlsx::write($path, $sheet);

        $this->post(route('assessments.upload', $assessment), ['file' => new UploadedFile($path, 'cat1.xlsx', null, null, true)], ['Accept' => 'application/json'])->assertOk();

        $scan = Scan::acrossSchools()->sole();
        $this->assertSame([ScanStatus::Ready, 'file', 0], [$scan->status, $scan->provider, $scan->pages]);
        Http::assertNothingSent();

        $html = $this->get(route('scans.show', $scan))->assertOk()->getContent();
        preg_match_all('/name="rows\[(\d+)\]\[(learner_id|mark)\]"[^>]*?value="([^"]*)"/s', $html, $inputs, PREG_SET_ORDER);
        $rows = [];
        foreach ($inputs as [, $index, $field, $value]) {
            $rows[(int) $index][$field] = $value;
        }
        $this->assertCount(45, $rows);

        $this->postJson(route('scans.confirm', $scan), ['rows' => $rows])->assertOk();
        $this->assertSame(45, AssessmentMark::query()->whereNotNull('mark')->count());
    }

    public function test_pdf_mark_lists_need_a_provider_that_reads_pdfs(): void
    {
        [$assessment] = $this->assessment();
        $pdf = UploadedFile::fake()->createWithContent('marks.pdf', '%PDF-1.4 fake');

        $this->post(route('assessments.upload', $assessment), ['file' => $pdf], ['Accept' => 'application/json'])
            ->assertStatus(422)->assertJsonValidationErrors(['file' => __('assessments.upload.pdf_not_supported')]);

        config(['teos.ai.provider' => 'anthropic']);
        Http::fake([self::ANTHROPIC => Http::response($this->claude([$this->row('0001', 'Amani Otieno', '40')]))]);
        $this->post(route('assessments.upload', $assessment), ['file' => UploadedFile::fake()->createWithContent('marks.pdf', '%PDF-1.4 fake')], ['Accept' => 'application/json'])->assertOk();

        Http::assertSent(fn (Request $request) => $request->data()['messages'][0]['content'][0]['type'] === 'document'
            && $request->data()['messages'][0]['content'][0]['source']['media_type'] === 'application/pdf');
        $this->assertSame(ScanStatus::Ready, Scan::acrossSchools()->sole()->status);
    }

    public function test_only_the_assessments_teacher_can_fill_it_and_only_the_super_admin_sees_accuracy(): void
    {
        [$assessment] = $this->assessment();
        $school = auth()->user()->school_id;

        $this->get(route('admin.scan-accuracy'))->assertForbidden();

        $this->app['auth']->forgetGuards();
        $this->signIn($this->userWithRole(Role::Teacher, ['school_id' => $school]));
        $this->get(route('assessments.fill', $assessment))->assertNotFound(); // teacher mode: a colleague's class is private
        $this->scan($assessment, 'mark_sheet')->assertForbidden();

        $this->app['auth']->forgetGuards();
        $this->signInAsSuperAdmin();
        $this->get(route('admin.scan-accuracy'))->assertOk()->assertSee(__('admin.accuracy.none'));
    }

    private function chat(array $learners): array
    {
        return [
            'model' => 'meta/llama-3.2-11b-vision-instruct',
            'choices' => [['message' => ['role' => 'assistant', 'content' => json_encode(['learners' => $learners, 'note' => ''])], 'finish_reason' => 'stop']],
            'usage' => ['prompt_tokens' => 6000, 'completion_tokens' => 80],
        ];
    }
}
