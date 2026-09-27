<?php

// app/Console/Commands/PruneLessonMaterials.php

namespace App\Console\Commands;

use App\Actions\LessonNotes\ManageLessonNotes;
use App\Models\LessonNote;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('teos:prune-lesson-materials')]
#[Description('Delete material uploaded for lesson notes once it is older than the retention limit (runs daily)')]
class PruneLessonMaterials extends Command
{
    public function handle(): int
    {
        $cutoff = now()->subDays((int) config('teos.lesson_notes.max_retention_days'));
        $deleted = 0;

        LessonNote::acrossSchools()
            ->whereNotNull('material_paths')
            ->where('created_at', '<', $cutoff)
            ->chunkById(100, function ($notes) use (&$deleted): void {
                foreach ($notes as $note) {
                    ManageLessonNotes::deleteMaterial($note);
                    $deleted++;
                }
            });

        $this->components->info("Deleted the material of {$deleted} lesson notes.");

        return self::SUCCESS;
    }
}
