<?php

// tests/Feature/Knec/ScheduleExtractionTest.php

namespace Tests\Feature\Knec;

use App\Enums\ScanStatus;
use App\Models\AiCall;
use App\Models\KnecDocument;
use App\Models\KnecExtraction;
use App\Models\SbaScheduleEntry;
use App\Support\Knec\ExtractionReview;
use App\Support\Knec\OfficialDocuments;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * "Extract SBA schedule" on the 2024 circular, with the AI faked: the review shows what was read with the
 * page, the super admin corrects it, and the saved entries match the circular's section 12.0.
 */
class ScheduleExtractionTest extends TestCase
{
    private const ANTHROPIC = 'https://api.anthropic.com/v1/messages';

    private const NVIDIA = 'https://integrate.api.nvidia.com/v1/chat/completions';

    private KnecDocument $circular;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        config([
            'teos.ai.provider' => 'anthropic',
            'teos.ai.providers.anthropic.api_key' => 'test-key',
            'teos.ai.providers.nvidia.api_key' => 'nvapi-test',
            'teos.ai.real_data_allowed' => false,
        ]);

        // The circular without its entries: the extraction has to make them.
        OfficialDocuments::load();
        $this->circular = KnecDocument::query()->where('reference', OfficialDocuments::CIRCULAR_2024)->sole();
        SbaScheduleEntry::query()->delete();
    }

    /**
     * Section 12.0 as a reader would give it back (with one mistake and one doubt to correct).
     *
     * @return list<array<string, mixed>>
     */
    private function rowsRead(): array
    {
        $row = fn (string $section, string $level, string $grades, string $tool, array $areas, array $variants, string $opens, string $upload, int $page, bool $unsure = false) => [
            'section' => $section, 'level' => $level, 'grades' => $grades, 'tool_type' => $tool, 'learning_areas' => $areas,
            'variants' => $variants, 'opens_on' => $opens, 'upload_by' => $upload, 'page' => $page, 'unsure' => $unsure,
        ];
        $variants = ['Regular Learners', 'Hearing Impairment', 'Visual Impairment', 'Physical Disabilities'];

        return [
            $row('12.1', 'Grade 3 and Foundation Level', '3', 'integrated', [], [...$variants, 'SNE Foundation Level'], '2024-06-03', '2024-07-31', 3),
            $row('12.2', 'Grade 4', '4', 'project', ['Agriculture & Nutrition'], [], '2024-05-02', '2024-07-31', 3),
            $row('12.2', 'Grade 4', '4', 'project', ['Creative Arts & Sports', 'Science & Technology'], [], '2024-07-01', '2024-07-31', 3),
            $row('12.3', 'Grade 5', '5', 'project', ['Agriculture & Nutrition'], [], '2024-05-02', '2024-07-31', 3),
            $row('12.3', 'Grade 5', '5', 'project', ['Creative Arts & Sports', 'Social Studies', 'Science & Technology'], [], '2024-07-01', '2024-07-31', 3),
            $row('12.4', 'SNE Intermediate Level', '', 'project', ['Communication, Social and Literacy Skills', 'Daily Living Skills and Religious Education', 'Sensory Motor Integration', 'Creative Activities', 'Numeracy Activities', 'Environmental Activities', 'Psychomotor Activities'], [], '2024-07-01', '2024-07-31', 3),
            $row('12.5', 'Grade 3', '3', 'written_test', ['Mathematics Activities', 'English Activities'], $variants, '2024-09-30', '2024-10-24', 3),
            // Misread: 24th October read as 24th September (before the tools open), and flagged unsure.
            $row('12.6', 'SNE Foundation Level', '', 'project', ['Activities of Daily Living', 'Communication, Social and Pre-Literacy Skills'], [], '30th September 2024', '2024-09-24', 3, unsure: true),
            $row('12.7', 'Grade 4 and Grade 5', 'Grade 4 and Grade 5', 'written_test', ['Mathematics', 'English', 'Kiswahili', 'Kenyan Sign Language', 'Agriculture & Nutrition', 'Science & Technology', 'Social Studies', 'Religious Education (CRE/IRE/HRE)', 'Creative Arts'], [], '2024-09-30', '2024-10-24', 4),
        ];
    }

    private function claude(array $rows, string $note = ''): array
    {
        return [
            'type' => 'message', 'model' => 'claude-sonnet-5', 'stop_reason' => 'end_turn', 'usage' => ['input_tokens' => 9000, 'output_tokens' => 1500],
            'content' => [['type' => 'text', 'text' => json_encode(['rows' => $rows, 'note' => $note])]],
        ];
    }

    /**
     * The review's rows posted back as they are, ticked.
     *
     * @return array<int, array<string, mixed>>
     */
    private function postedRows(array $rows): array
    {
        return array_map(fn (array $row) => [
            'include' => '1', 'section' => $row['section'], 'level' => $row['level'], 'grades' => $row['grades'], 'tool_type' => $row['tool_type'],
            'learning_areas' => implode('; ', $row['learning_areas']), 'variants' => implode('; ', $row['variants']),
            'opens_on' => $row['opens_on'], 'upload_by' => $row['upload_by'], 'page' => (string) $row['page'],
        ], $rows);
    }

    public function test_the_super_admin_extracts_reviews_and_saves_the_2024_schedule(): void
    {
        Http::fake([self::ANTHROPIC => Http::response($this->claude($this->rowsRead(), 'Table continues on page 4.'))]);
        $this->signInAsSuperAdmin();

        // Test mode (no real learner data allowed) doesn't stop it, even in production: the circular holds no learner data.
        $this->app['env'] = 'production';
        $this->withoutMiddleware(PreventRequestForgery::class);
        $response = $this->postJson(route('admin.knec-documents.extract', $this->circular), ['source' => 'pdf'])->assertOk();
        $this->app['env'] = 'testing';

        $extraction = KnecExtraction::query()->sole();
        $this->assertSame(ScanStatus::Ready, $extraction->status);
        $response->assertJson(['redirect' => route('admin.extractions.show', $extraction)]);

        // The whole PDF went as a document, marked as having no learner data; the call is logged.
        Http::assertSent(fn (Request $request) => data_get($request->data(), 'messages.0.content.0.type') === 'document'
            && data_get($request->data(), 'messages.0.content.0.source.media_type') === 'application/pdf');
        $call = AiCall::query()->sole();
        $this->assertSame(['knec.sba_schedule', 'anthropic', 'ok'], [$call->feature, $call->provider, $call->status]);
        $this->assertGreaterThan(0, $call->cost_micro_usd);

        // The review: every row with its page, the doubtful one highlighted, the impossible date marked.
        $page = $this->get(route('admin.extractions.show', $extraction))->assertOk()
            ->assertSee(__('knec.extract.review_title'))
            ->assertSee('Table continues on page 4.')
            ->assertSee('Kenyan Sign Language')
            ->assertSee(__('knec.extract.dates_order'))
            ->assertSee('2024-09-30', false);
        $this->assertSame(9, substr_count($page->getContent(), 'data-teos-review-row'));

        // Saving as read is refused and points at the bad cell; nothing is saved.
        $rows = $this->postedRows($this->rowsRead());
        $rows[7]['opens_on'] = '2024-09-30';
        $this->postJson(route('admin.extractions.confirm', $extraction), ['rows' => $rows])->assertJsonValidationErrors(['rows.7.upload_by']);
        $this->assertSame(0, SbaScheduleEntry::query()->count());

        // Corrected (24 October), one row unticked and ticked back: saved as nine entries linked to the circular.
        $rows[7]['upload_by'] = '2024-10-24';
        $this->postJson(route('admin.extractions.confirm', $extraction), ['rows' => $rows])->assertOk()
            ->assertJson(['message' => trans_choice('knec.extract.saved', 9, ['count' => 9])]);

        $entries = SbaScheduleEntry::query()->orderBy('id')->get();
        $this->assertCount(9, $entries);
        $this->assertTrue($entries->every(fn (SbaScheduleEntry $entry) => $entry->knec_document_id === $this->circular->id));
        $this->assertSame(
            ['12.1', '12.2', '12.2', '12.3', '12.3', '12.4', '12.5', '12.6', '12.7'],
            $entries->pluck('section')->all(),
        );
        $this->assertSame([4, 5], $entries[8]->grades);
        $this->assertSame(4, $entries[8]->page);
        $this->assertSame([[], []], [$entries[5]->grades, $entries[7]->grades]);
        $this->assertSame(['2024-09-30', '2024-10-24'], [$entries[7]->opens_on->toDateString(), $entries[7]->upload_by->toDateString()]);

        // It is exactly what the circular says (the same as the entries loaded from OfficialDocuments).
        foreach (OfficialDocuments::schedule2024() as $index => $expected) {
            $this->assertSame([$expected['grades'], $expected['tool_type']->value, $expected['learning_areas'], $expected['opens_on'], $expected['upload_by'], $expected['page']],
                [$entries[$index]->grades, $entries[$index]->tool_type->value, $entries[$index]->learning_areas, $entries[$index]->opens_on->toDateString(), $entries[$index]->upload_by->toDateString(), $entries[$index]->page], "Row {$index}");
        }

        $this->assertSame(ScanStatus::Saved, $extraction->fresh()->status);

        // Reading it again: the rows already saved are skipped.
        $this->postJson(route('admin.knec-documents.extract', $this->circular), ['source' => 'pdf'])->assertOk();
        $again = KnecExtraction::query()->latest('id')->first();
        $this->get(route('admin.extractions.show', $again))->assertSee(__('knec.extract.duplicate'));
        $this->postJson(route('admin.extractions.confirm', $again), ['rows' => $rows])->assertOk()->assertJson(['message' => trans_choice('knec.extract.saved', 0)]);
        $this->assertSame(9, SbaScheduleEntry::query()->count());
    }

    public function test_page_photos_work_with_a_reader_that_takes_one_photo_at_a_time(): void
    {
        config(['teos.ai.provider' => 'nvidia']);
        $rows = $this->rowsRead();
        $chat = fn (array $pageRows) => ['id' => 'x', 'model' => 'meta/llama', 'choices' => [['index' => 0, 'message' => ['role' => 'assistant', 'content' => json_encode(['rows' => $pageRows, 'note' => ''])], 'finish_reason' => 'stop']], 'usage' => ['prompt_tokens' => 10, 'completion_tokens' => 10]];
        // Each call numbers its one photo as page 1.
        Http::fakeSequence(self::NVIDIA)
            ->push($chat(array_map(fn ($row) => [...$row, 'page' => 1], array_slice($rows, 0, 8))))
            // The printed page number ("Page 4 of 4") instead of the photo's: still page 4.
            ->push($chat([[...$rows[8], 'page' => 4]]));
        $this->signInAsSuperAdmin();

        // The PDF itself needs a reader that reads PDFs.
        $this->postJson(route('admin.knec-documents.extract', $this->circular), ['source' => 'pdf'])->assertJsonValidationErrors('source');
        $this->postJson(route('admin.knec-documents.extract', $this->circular), ['source' => 'photos'])->assertJsonValidationErrors('photos');

        $photo = fn (string $name) => UploadedFile::fake()->image($name, 800, 1100);
        $this->post(route('admin.knec-documents.extract', $this->circular), ['source' => 'photos', 'first_page' => 3, 'photos' => [$photo('p3.jpg'), $photo('p4.jpg')]], ['Accept' => 'application/json'])->assertOk();

        $extraction = KnecExtraction::query()->sole();
        $this->assertSame(ScanStatus::Ready, $extraction->status);
        $this->assertSame([3, 3, 3, 3, 3, 3, 3, 3, 4], array_column($extraction->result['rows'], 'page'));
        $this->assertSame('2024-09-30', $extraction->result['rows'][7]['opens_on']);
        $this->assertSame('4, 5', $extraction->result['rows'][8]['grades']);

        // The photos are gone once read (like scans).
        $this->assertNull($extraction->images);
        $this->assertSame([], Storage::disk('local')->files('knec-extractions'));
        Http::assertSentCount(2);
    }

    public function test_a_failed_reading_offers_a_retry_and_the_manual_form(): void
    {
        Http::fakeSequence(self::ANTHROPIC)
            ->push(['type' => 'error', 'error' => ['type' => 'invalid_request_error']], 400)
            ->push($this->claude(array_slice($this->rowsRead(), 0, 1)));
        $this->signInAsSuperAdmin();

        $this->postJson(route('admin.knec-documents.extract', $this->circular), ['source' => 'pdf'])->assertOk();
        $extraction = KnecExtraction::query()->sole();
        $this->assertSame(ScanStatus::Failed, $extraction->status);

        $this->get(route('admin.extractions.show', $extraction))->assertOk()
            ->assertSee(__('knec.extract.retry'))
            ->assertSee(route('admin.sba-schedule.create', ['document' => $this->circular->id]), false);

        $this->postJson(route('admin.extractions.retry', $extraction))->assertOk();
        $this->assertSame(ScanStatus::Ready, $extraction->fresh()->status);

        $this->deleteJson(route('admin.extractions.destroy', $extraction))->assertOk();
        $this->assertSame(ScanStatus::Cancelled, $extraction->fresh()->status);
    }

    public function test_the_review_highlights_readings_that_look_wrong_even_when_the_reader_was_sure(): void
    {
        // What a small model really gave for 12.1 (QA run, 2026-09-27): learner groups as learning areas, a written test.
        $misread = [...$this->rowsRead()[0], 'tool_type' => 'written_test', 'learning_areas' => ['Regular Learners', 'Hearing Impairment'], 'page' => 9];
        Http::fake([self::ANTHROPIC => Http::response($this->claude([$misread, $this->rowsRead()[1]]))]);
        $this->signInAsSuperAdmin();

        $this->postJson(route('admin.knec-documents.extract', $this->circular), ['source' => 'pdf'])->assertOk();
        $extraction = KnecExtraction::query()->sole()->load('document');
        $rows = ExtractionReview::rows($extraction);

        $this->assertEqualsCanonicalizing(['learning_areas', 'page'], $rows[0]['doubtful']);
        $this->assertSame([], $rows[1]['doubtful']);
        $this->get(route('admin.extractions.show', $extraction))->assertOk()->assertSee(__('ui.review.check_highlighted'));
    }

    public function test_only_the_super_admin_can_extract(): void
    {
        Http::fake();
        $this->signInAsTeacher();

        $this->postJson(route('admin.knec-documents.extract', $this->circular), ['source' => 'pdf'])->assertForbidden();
        $this->assertSame(0, KnecExtraction::query()->count());
        Http::assertNothingSent();
    }

    public function test_the_framework_is_not_a_circular(): void
    {
        Http::fake();
        $this->signInAsSuperAdmin();
        $framework = KnecDocument::query()->where('type', 'framework')->sole();

        $this->postJson(route('admin.knec-documents.extract', $framework), ['source' => 'pdf'])->assertJsonValidationErrors(['source' => __('knec.extract.not_circular')]);
    }

    public function test_the_super_admin_adds_and_corrects_an_entry_by_hand(): void
    {
        $this->signInAsSuperAdmin();
        $this->get(route('admin.sba-schedule.create', ['document' => $this->circular->id]))->assertOk();

        $this->postJson(route('admin.sba-schedule.store'), [
            'knec_document_id' => $this->circular->id, 'section' => '12.2', 'page' => 3, 'level_label' => 'Grade 4', 'grades' => [4], 'tool_type' => 'project',
            'learning_areas' => "Agriculture & Nutrition\n", 'opens_on' => '2024-05-02', 'upload_by' => '2024-04-30',
        ])->assertJsonValidationErrors(['upload_by']);

        $this->postJson(route('admin.sba-schedule.store'), [
            'knec_document_id' => $this->circular->id, 'section' => '12.2', 'page' => 3, 'level_label' => 'Grade 4', 'grades' => [4], 'tool_type' => 'project',
            'learning_areas' => "Agriculture & Nutrition\n", 'opens_on' => '2024-05-02', 'upload_by' => '2024-07-31',
        ])->assertOk();

        $entry = SbaScheduleEntry::query()->sole();
        $this->assertSame([['Agriculture & Nutrition'], [4], 3], [$entry->learning_areas, $entry->grades, $entry->page]);
        $this->get(route('admin.sba-schedule.index'))->assertOk()->assertSee('Agriculture &amp; Nutrition', false)->assertSee(__('knec.closed'));

        $this->signInAsTeacher();
        $this->postJson(route('admin.sba-schedule.store'), ['level_label' => 'X'])->assertForbidden();
    }
}
