<?php

// app/Jobs/ReadExamPaper.php

namespace App\Jobs;

use App\Models\ExamAnalysis;
use App\Models\LearningArea;
use App\Models\SubStrand;
use App\Services\Ai\AiClient;
use App\Services\Ai\AiException;
use App\Services\Ai\Readers\ExamPaperReader;
use App\Support\Scans\ScanImages;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Reads an exam paper (and marking scheme) into questions mapped to the teacher's curriculum, in the background.
 * The questions wait for the teacher's review (status "review"); a failure keeps the reason, and the teacher can
 * type the questions instead.
 */
class ReadExamPaper implements ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    public int $timeout = 240;

    public function __construct(public int $analysisId) {}

    public function handle(AiClient $client, ExamPaperReader $reader): void
    {
        $analysis = ExamAnalysis::acrossSchools()->find($this->analysisId);
        if ($analysis === null || $analysis->status !== ExamAnalysis::EXTRACTING) {
            return;
        }

        $area = LearningArea::acrossSchools()->findOrFail($analysis->learning_area_id);
        $subStrands = SubStrand::query()
            ->whereHas('strand', fn ($query) => $query->withoutGlobalScopes()->where('learning_area_id', $area->id))
            ->with(['strand' => fn ($query) => $query->withoutGlobalScopes()])
            ->get()
            ->mapWithKeys(fn (SubStrand $sub) => [$sub->id => $sub->number.' '.$sub->name.' (strand '.$sub->strand?->number.' '.$sub->strand?->name.')'])
            ->all();

        $paper = ScanImages::loadPaths($analysis->paper_paths ?? []);
        $pages = [...$paper, ...ScanImages::loadPaths($analysis->scheme_paths ?? [])];

        try {
            $questions = $reader->check(
                $client->readJson($reader->request($analysis, $area->name, $area->grade->label(), $subStrands, $pages, count($paper))),
                $subStrands,
                (int) config('teos.exams.max_questions'),
            );
        } catch (AiException $exception) {
            $analysis->forceFill(['status' => ExamAnalysis::REVIEW, 'extracted' => ['questions' => []], 'error' => mb_substr($exception->teacherMessage(), 0, 255)])->save();

            return;
        }

        $analysis->forceFill(['status' => ExamAnalysis::REVIEW, 'extracted' => ['questions' => $questions], 'error' => $questions === [] ? __('exams.nothing_read') : null])->save();
    }
}
