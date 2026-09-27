<?php

// app/Jobs/DraftExamInsights.php

namespace App\Jobs;

use App\Models\ExamAnalysis;
use App\Services\Ai\AiClient;
use App\Services\Ai\AiException;
use App\Services\Ai\Readers\ExamInsightsWriter;
use App\Support\Exams\ExamInsights;
use App\Support\Exams\ExamMetrics;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Writes the plain-language insights for an exam from its metrics and learner codes, in the background.
 */
class DraftExamInsights implements ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    public int $timeout = 180;

    public function __construct(public int $analysisId) {}

    public function handle(AiClient $client, ExamInsightsWriter $writer): void
    {
        $analysis = ExamAnalysis::acrossSchools()->find($this->analysisId);
        if ($analysis === null || $analysis->insights_status !== 'drafting') {
            return;
        }

        $metrics = ExamMetrics::for($analysis);

        try {
            $insights = $writer->check($client->readJson($writer->request($analysis, ExamInsights::facts($analysis, $metrics))), array_keys($metrics['codes']));
        } catch (AiException $exception) {
            $analysis->forceFill(['insights_status' => 'failed', 'error' => mb_substr($exception->teacherMessage(), 0, 255)])->save();

            return;
        }

        $analysis->forceFill(['insights' => $insights + ['written_at' => now()->toIso8601String()], 'insights_status' => 'ready', 'error' => null])->save();
    }
}
