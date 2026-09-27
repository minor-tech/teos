<?php

// app/Console/Commands/PruneTeachingMaterials.php

namespace App\Console\Commands;

use App\Actions\Exams\ManageExamAnalyses;
use App\Actions\LessonNotes\ManageLessonNotes;
use App\Models\ExamAnalysis;
use App\Models\LessonNote;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('teos:prune-teaching-materials')]
#[Description('Delete material uploaded for lesson notes and exam papers read for the performance tracker once older than the retention limit (runs daily)')]
class PruneTeachingMaterials extends Command
{
    public function handle(): int
    {
        $notes = 0;
        $exams = 0;

        LessonNote::acrossSchools()
            ->whereNotNull('material_paths')
            ->where('created_at', '<', now()->subDays((int) config('teos.lesson_notes.max_retention_days')))
            ->chunkById(100, function ($batch) use (&$notes): void {
                foreach ($batch as $note) {
                    ManageLessonNotes::deleteMaterial($note);
                    $notes++;
                }
            });

        ExamAnalysis::acrossSchools()
            ->where(fn ($query) => $query->whereNotNull('paper_paths')->orWhereNotNull('scheme_paths'))
            ->where('created_at', '<', now()->subDays((int) config('teos.exams.max_retention_days')))
            ->chunkById(100, function ($batch) use (&$exams): void {
                foreach ($batch as $analysis) {
                    ManageExamAnalyses::deletePapers($analysis);
                    $exams++;
                }
            });

        $this->components->info("Deleted the material of {$notes} lesson notes and the papers of {$exams} exams.");

        return self::SUCCESS;
    }
}
