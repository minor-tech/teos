<?php

// tests/Feature/Sba/SbaToolTest.php

namespace Tests\Feature\Sba;

use App\Actions\Sba\SaveSbaTool;
use App\Enums\Level;
use App\Enums\SbaToolStatus;
use App\Models\SbaTool;
use App\Support\Sba\CriterionScore;
use App\Support\Sba\ToolChecker;
use App\Support\Sba\ToolData;
use App\Support\Sba\ToolLevels;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/**
 * KNEC SBA tools as data: the real Creative Arts Grade 4 tool (2025) keeps its numbers, the checker finds the
 * document's own mistake and every kind of mistake a reading can make, levels come from the tool's own tables,
 * and a score the tool doesn't allow is never accepted.
 */
class SbaToolTest extends TestCase
{
    /**
     * @return array<string, mixed>
     */
    private function creativeArts(): array
    {
        return ToolData::clean(require base_path('tests/Fixtures/sba/creative-arts-grade-4-2025.php'));
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function criterion(array $data, int $number): array
    {
        foreach (ToolData::criteria($data) as $entry) {
            if ($entry['criterion']['number'] === $number) {
                return $entry['criterion'];
            }
        }

        $this->fail("No criterion {$number}.");
    }

    /**
     * @param  list<array{code: string}>  $warnings
     * @return list<string>
     */
    private function codes(array $warnings): array
    {
        return array_map(fn (array $warning) => $warning['code'], $warnings);
    }

    public function test_the_creative_arts_tool_keeps_knec_numbers(): void
    {
        $data = $this->creativeArts();

        $this->assertSame(60, $data['total_marks']);
        $this->assertSame('2025-05-28', $data['completes_by']);
        $this->assertSame([20, 20, 20], array_map(fn (array $part) => $part['marks'], $data['parts']));
        $this->assertSame(
            [8, 4, 4, 4, 8, 4, 4, 4, 8, 7, 5],
            array_map(fn (array $entry) => $entry['criterion']['max_marks'], ToolData::criteria($data)),
        );
        $this->assertSame(range(1, 11), array_map(fn (array $entry) => $entry['criterion']['number'], ToolData::criteria($data)));
        $this->assertSame(['group', 12, 15], [$data['parts'][1]['tasks'][0]['grouping'], $data['parts'][1]['tasks'][0]['group_min'], $data['parts'][1]['tasks'][0]['group_max']]);
    }

    public function test_the_checker_finds_only_the_documents_own_mistake(): void
    {
        $warnings = ToolChecker::check($this->creativeArts());

        // Task 10's checklist numbers two skills "5" (Focus and Speed maintenance); everything else adds up.
        $this->assertSame(['item_number_repeated'], $this->codes($warnings));
        $this->assertSame('Part III (Physical and Health Education) › Criterion 10', $warnings[0]['where']);
        $this->assertStringContainsString('5', $warnings[0]['message']);
    }

    public function test_the_overall_level_comes_from_the_tools_own_range_table(): void
    {
        $ranges = $this->creativeArts()['ranges'];

        $this->assertSame(Level::Exceeding, ToolLevels::level($ranges, 60));
        $this->assertSame(Level::Exceeding, ToolLevels::level($ranges, 45));
        $this->assertSame(Level::Meeting, ToolLevels::level($ranges, 44));
        $this->assertSame(Level::Meeting, ToolLevels::level($ranges, 30));
        $this->assertSame(Level::Approaching, ToolLevels::level($ranges, 29));
        $this->assertSame(Level::Below, ToolLevels::level($ranges, 14));
        $this->assertSame(Level::Below, ToolLevels::level($ranges, 0));
        $this->assertNull(ToolLevels::level($ranges, 61));
    }

    public function test_the_checker_reports_totals_that_do_not_add_up(): void
    {
        $data = $this->creativeArts();
        $data['total_marks'] = 50;
        $data['parts'][0]['tasks'][0]['marks'] = 18;
        $data['parts'][1]['marks'] = 22;

        $codes = $this->codes(ToolChecker::check($data));

        $this->assertContains('parts_sum', $codes);
        $this->assertContains('task_sum', $codes);
        $this->assertContains('part_sum', $codes);
        $this->assertContains('ranges_top', $codes);
        $this->assertContains('sheet_sum', $codes);
    }

    public function test_the_checker_reports_band_gaps_overlaps_and_a_wrong_top(): void
    {
        $data = $this->creativeArts();
        // Criterion 1: ME 5–5 leaves 6 without a level; criterion 5: AE 3–5 overlaps ME 5–6; criterion 2: EE ends at 3.
        $data['parts'][0]['tasks'][0]['criteria'][0]['bands'][1]['max'] = 5;
        $data['parts'][1]['tasks'][0]['criteria'][0]['bands'][2]['max'] = 5;
        $data['parts'][0]['tasks'][0]['criteria'][1]['bands'][0] = ['level' => 'EE', 'min' => 3, 'max' => 3, 'descriptor' => 'x'];

        $codes = $this->codes(ToolChecker::check($data));

        $this->assertContains('bands_gap', $codes);
        $this->assertContains('bands_overlap', $codes);
        $this->assertContains('bands_top', $codes);
    }

    public function test_the_checker_reports_ranges_that_leave_totals_without_a_level(): void
    {
        $data = $this->creativeArts();
        $data['ranges'][3]['min'] = 1;
        $data['ranges'][2]['min'] = 16;

        $codes = $this->codes(ToolChecker::check($data));

        $this->assertContains('ranges_bottom', $codes);
        $this->assertContains('ranges_gap', $codes);
    }

    public function test_the_checker_reports_numbering_checklist_points_and_score_sheet_mistakes(): void
    {
        $data = $this->creativeArts();
        $data['parts'][2]['tasks'][2]['criteria'][0]['number'] = 12;
        $data['parts'][2]['tasks'][1]['criteria'][0]['items'][6]['marks'] = 2;
        $data['score_sheet'][1]['max'] = 5;
        $data['parts'][0]['tasks'][0]['criteria'][3] = ToolData::criterion([
            'number' => 4, 'name' => 'Craftsmanship', 'max_marks' => 4, 'method' => 'points',
            'items' => [['points' => 3, 'descriptor' => 'Neat'], ['points' => 3, 'descriptor' => 'Some fraying']],
        ]);

        $codes = $this->codes(ToolChecker::check($data));

        $this->assertContains('criterion_numbers_gap', $codes);
        $this->assertContains('sheet_unknown_column', $codes);
        $this->assertContains('sheet_missing_columns', $codes);
        $this->assertContains('checklist_sum', $codes);
        $this->assertContains('sheet_max', $codes);
        $this->assertContains('points_max', $codes);
        $this->assertContains('points_repeated', $codes);
    }

    public function test_a_band_score_must_sit_inside_the_chosen_levels_band(): void
    {
        $execution = $this->criterion($this->creativeArts(), 1);

        $this->assertSame(['marks' => 7, 'level' => 'EE', 'checked' => null, 'not_done' => false], CriterionScore::resolve($execution, ['level' => 'EE', 'marks' => 7]));
        $this->assertSame([8, 7], ToolLevels::marksFor($execution['bands'], Level::Exceeding));

        foreach ([['level' => 'EE', 'marks' => 6], ['level' => 'BE', 'marks' => 0], ['level' => 'EE'], ['marks' => 7], ['level' => 'XX', 'marks' => 7]] as $input) {
            try {
                CriterionScore::resolve($execution, $input);
                $this->fail('Accepted '.json_encode($input));
            } catch (ValidationException $exception) {
                $this->assertArrayHasKey('score', $exception->errors());
            }
        }
    }

    public function test_a_single_mark_band_needs_no_mark_chosen(): void
    {
        $colour = $this->criterion($this->creativeArts(), 2);

        $this->assertSame(3, CriterionScore::resolve($colour, ['level' => 'ME'])['marks']);
    }

    public function test_a_checklist_adds_up_the_skills_observed_and_reads_its_level(): void
    {
        $sprintStart = $this->criterion($this->creativeArts(), 9);

        $score = CriterionScore::resolve($sprintStart, ['checked' => ['0', 1, 2, 3, 4, 5, 5]]);

        $this->assertSame(6, $score['marks']);
        $this->assertSame('ME', $score['level']);
        $this->assertSame([0, 1, 2, 3, 4, 5], $score['checked']);
        $this->assertSame('BE', CriterionScore::resolve($sprintStart, ['checked' => []])['level']);

        $this->expectException(ValidationException::class);
        CriterionScore::resolve($sprintStart, ['checked' => [8]]);
    }

    public function test_a_points_score_must_be_one_the_tool_gives(): void
    {
        $problem = ToolData::criterion([
            'number' => 1, 'name' => 'Identifying a problem in the school or community', 'max_marks' => 2, 'method' => 'points',
            'items' => [
                ['points' => 2, 'descriptor' => 'Clearly identifies a relevant problem in the school or community'],
                ['points' => 1, 'descriptor' => 'Identifies a problem that is not relevant to the school or community'],
                ['points' => 0, 'descriptor' => 'Does not identify a problem'],
            ],
        ]);

        $warnings = ToolChecker::check([
            'total_marks' => 2, 'ranges' => [], 'score_sheet' => null,
            'parts' => [['number' => null, 'title' => 'ICT project', 'marks' => 2, 'ranges' => null, 'tasks' => [
                ['number' => '1', 'title' => 'Collecting and analysing information', 'marks' => 2, 'grouping' => 'individual', 'group_min' => null, 'group_max' => null, 'criteria' => [$problem]],
            ]]],
        ]);
        $this->assertSame(['ranges_missing'], $this->codes($warnings));

        $this->assertSame(1, CriterionScore::resolve($problem, ['points' => 1])['marks']);
        $this->assertSame(0, CriterionScore::resolve($problem, ['points' => '0'])['marks']);

        $this->expectException(ValidationException::class);
        CriterionScore::resolve($problem, ['points' => 3]);
    }

    public function test_not_done_scores_zero_on_any_criterion(): void
    {
        $data = $this->creativeArts();

        foreach ([1, 9] as $number) {
            $this->assertSame(['marks' => 0, 'level' => null, 'checked' => null, 'not_done' => true], CriterionScore::resolve($this->criterion($data, $number), ['not_done' => '1']));
        }
    }

    public function test_a_tool_is_saved_as_a_draft_with_its_warnings_and_reads_back_unchanged(): void
    {
        $tool = app(SaveSbaTool::class)->handle(require base_path('tests/Fixtures/sba/creative-arts-grade-4-2025.php'));

        $this->assertSame(SbaToolStatus::Draft, $tool->status);
        $this->assertSame(['item_number_repeated'], $this->codes($tool->warnings));
        $this->assertSame(11, $tool->criteria()->count());

        $loaded = SbaTool::query()->with('parts.tasks.criteria')->findOrFail($tool->id);
        $this->assertSame($this->creativeArts(), $loaded->toData());
    }

    public function test_saving_again_replaces_a_drafts_content(): void
    {
        $save = app(SaveSbaTool::class);
        $tool = $save->handle(require base_path('tests/Fixtures/sba/creative-arts-grade-4-2025.php'));

        $data = $this->creativeArts();
        $data['parts'][2]['tasks'][1]['criteria'][0]['items'][5]['number'] = 6;
        $save->handle($data, tool: $tool);

        $this->assertSame([], $tool->refresh()->warnings);
        $this->assertSame(11, $tool->criteria()->count());
        $this->assertSame(1, SbaTool::query()->count());
    }

    public function test_a_tool_needs_its_basics_and_unique_criterion_numbers(): void
    {
        $data = $this->creativeArts();
        $data['title'] = '';
        $data['grades'] = [];
        $data['parts'][0]['tasks'][0]['criteria'][1]['number'] = 1;

        try {
            app(SaveSbaTool::class)->handle($data);
            $this->fail('A tool without a title, grades or unique criterion numbers was saved.');
        } catch (ValidationException $exception) {
            $this->assertEqualsCanonicalizing(['title', 'grades', 'parts'], array_keys($exception->errors()));
        }

        $this->assertSame(0, SbaTool::query()->count());
    }
}
