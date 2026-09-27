<?php

// app/Jobs/GenerateLessonNotes.php

namespace App\Jobs;

use App\Models\LessonNote;
use App\Services\Ai\AiClient;
use App\Services\Ai\AiException;
use App\Services\Ai\AiProvider;
use App\Services\Ai\Readers\LessonNoteWriter;
use App\Support\LessonNotes\LessonNoteHtml;
use App\Support\Scans\ScanImages;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Generates one set of lesson notes in the background from the curriculum, the teacher's preferences and any
 * material they uploaded. The notes stay "AI-drafted" until the teacher saves an edit. A failure is kept on the
 * note with the reason, so the teacher can try again or write the notes by hand.
 */
class GenerateLessonNotes implements ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    public int $timeout = 240;

    public function __construct(public int $noteId) {}

    public function handle(AiClient $client, LessonNoteWriter $writer): void
    {
        $note = LessonNote::acrossSchools()->with(['learningArea', 'strand', 'subStrand'])->find($this->noteId);
        if ($note === null || $note->status !== LessonNote::GENERATING) {
            return;
        }

        // Providers that read one page per call would split the notes; they get the first pages only.
        $material = array_slice(ScanImages::loadPaths($note->material_paths ?? []), 0, max(1, AiProvider::current()->imagesPerCall));

        try {
            $answer = $writer->check($client->readJson($writer->request($note, [
                'grade' => (string) $note->learningArea?->grade->label(),
                'learning_area' => (string) $note->learningArea?->name,
                'strand' => $note->strand?->name,
                'sub_strand' => $note->subStrand?->name,
            ], $material)));
        } catch (AiException $exception) {
            $note->forceFill(['status' => LessonNote::FAILED, 'error' => mb_substr($exception->teacherMessage(), 0, 255)])->save();

            return;
        }

        $fromMaterial = collect((array) $answer['sections'])->contains(fn ($section) => (bool) ($section['from_material'] ?? false));

        $note->forceFill([
            'content' => LessonNoteHtml::fromAi($answer),
            'status' => LessonNote::READY,
            'ai_drafted' => true,
            'from_material' => $material !== [] && $fromMaterial,
            'error' => null,
        ])->save();
    }
}
