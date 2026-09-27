<?php

// app/Actions/LessonNotes/ManageLessonNotes.php

namespace App\Actions\LessonNotes;

use App\Enums\Permission;
use App\Jobs\GenerateLessonNotes;
use App\Models\LearningArea;
use App\Models\LessonNote;
use App\Models\SchoolClass;
use App\Models\SubStrand;
use App\Models\User;
use App\Services\Ai\AiProvider;
use App\Services\Ai\AiSpend;
use App\Support\Assessment\AssessmentSubjects;
use App\Support\Audit;
use App\Support\CurrentSchool;
use App\Support\LessonNotes\LessonNoteHtml;
use App\Support\LessonNotes\LessonNotePreferences;
use App\Support\Scans\ScanImages;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Lesson notes: generate them (a class and learning area the teacher teaches, an optional strand/sub-strand, the
 * topic, their preferences, which are remembered, and up to 4 files of their own material), save an edit (then no
 * longer "AI-drafted"), share with colleagues in the school, generate again with other preferences (a new note, so
 * nothing edited is lost), delete. No learner data is involved, so this works in test mode too.
 */
class ManageLessonNotes
{
    /**
     * @param  array<string, mixed>  $input  subject ("classId-areaId"), sub_strand_id, topic, preferences[...], material[] (files)
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function generate(User $actor, array $input): LessonNote
    {
        self::authorize($actor);

        $maxKb = (int) config('teos.lesson_notes.max_file_kb');
        $data = Validator::make($input, [
            'subject' => ['required', 'string', 'regex:/^\d+-\d+$/'],
            'sub_strand_id' => ['nullable', 'integer'],
            'topic' => ['required', 'string', 'min:3', 'max:200'],
            'material' => ['nullable', 'array', 'max:'.(int) config('teos.lesson_notes.max_files')],
            'material.*' => ['file', 'max:'.$maxKb, 'mimes:jpg,jpeg,png,webp,pdf'],
            ...LessonNotePreferences::rules(),
        ], ['subject.required' => __('lesson_notes.choose_subject')])->validate();

        [$classId, $areaId] = array_map('intval', explode('-', $data['subject']));
        if (! array_key_exists($data['subject'], AssessmentSubjects::options($actor))) {
            throw ValidationException::withMessages(['subject' => __('lesson_notes.choose_subject')]);
        }

        $area = LearningArea::acrossSchools()->findOrFail($areaId);
        $subStrand = null;
        if (! empty($data['sub_strand_id'])) {
            $subStrand = SubStrand::query()->with(['strand' => fn ($query) => $query->withoutGlobalScopes()])->find((int) $data['sub_strand_id']);
            if ($subStrand === null || $subStrand->strand?->learning_area_id !== $area->id) {
                throw ValidationException::withMessages(['sub_strand_id' => __('lesson_notes.choose_sub_strand')]);
            }
        }

        /** @var list<UploadedFile> $files */
        $files = array_values(array_filter((array) ($data['material'] ?? []), fn ($file) => $file instanceof UploadedFile));
        $hasPdf = collect($files)->contains(fn (UploadedFile $file) => strtolower($file->getClientOriginalExtension()) === 'pdf' || $file->getMimeType() === 'application/pdf');
        if ($hasPdf && AiProvider::current()->driver !== 'anthropic') {
            throw ValidationException::withMessages(['material' => __('lesson_notes.pdf_not_supported')]);
        }

        self::checkAi();

        $preferences = LessonNotePreferences::clean((array) $data['preferences']);
        $actor->forceFill(['lesson_note_preferences' => $preferences])->save();

        $note = app(CurrentSchool::class)->runFor((int) $actor->school_id, function () use ($actor, $classId, $area, $subStrand, $data, $preferences, $files): LessonNote {
            $note = (new LessonNote)->forceFill([
                'school_id' => $actor->school_id,
                'owner_id' => $actor->id,
                'school_class_id' => SchoolClass::acrossSchools()->where('school_id', $actor->school_id)->whereKey($classId)->exists() ? $classId : null,
                'learning_area_id' => $area->id,
                'strand_id' => $subStrand?->strand_id,
                'sub_strand_id' => $subStrand?->id,
                'topic' => trim($data['topic']),
                'preferences' => $preferences,
                'status' => LessonNote::GENERATING,
                'material_paths' => $files === [] ? null : array_map(fn (UploadedFile $file) => self::store($file, (int) $actor->school_id), $files),
                'material_names' => $files === [] ? null : array_map(fn (UploadedFile $file) => mb_substr($file->getClientOriginalName(), 0, 120), $files),
            ]);
            $note->save();

            return $note;
        });

        Audit::record('lesson_note.generated', $actor, $note);
        GenerateLessonNotes::dispatch($note->id);

        return $note->refresh();
    }

    /**
     * Generates the notes again with other preferences, as a new note (the same curriculum, topic and material while
     * the material is still kept).
     *
     * @param  array<string, mixed>  $input  preferences[...]
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function again(User $actor, LessonNote $source, array $input): LessonNote
    {
        self::authorizeOwner($actor, $source);

        $data = Validator::make($input, LessonNotePreferences::rules())->validate();
        self::checkAi();

        $preferences = LessonNotePreferences::clean((array) $data['preferences']);
        $actor->forceFill(['lesson_note_preferences' => $preferences])->save();

        $paths = [];
        foreach ($source->materials_deleted_at === null ? ($source->material_paths ?? []) : [] as $path) {
            if (Storage::disk('local')->exists($path)) {
                $copy = dirname($path).'/'.uniqid('again-', true).'.'.pathinfo($path, PATHINFO_EXTENSION);
                Storage::disk('local')->copy($path, $copy);
                $paths[] = $copy;
            }
        }

        $note = app(CurrentSchool::class)->runFor($source->school_id, function () use ($source, $preferences, $paths): LessonNote {
            $note = $source->replicate(['content', 'status', 'ai_drafted', 'from_material', 'shared', 'error', 'material_paths', 'material_names', 'materials_deleted_at']);
            $note->forceFill([
                'preferences' => $preferences,
                'status' => LessonNote::GENERATING,
                'ai_drafted' => true,
                'shared' => false,
                'material_paths' => $paths === [] ? null : $paths,
                'material_names' => $paths === [] ? null : $source->material_names,
            ])->save();

            return $note;
        });

        Audit::record('lesson_note.generated', $actor, $note, ['again_from' => $source->id]);
        GenerateLessonNotes::dispatch($note->id);

        return $note->refresh();
    }

    /**
     * Saves the teacher's edit (cleaned HTML) and whether colleagues see it. An edit ends "AI-drafted".
     *
     * @param  array<string, mixed>  $input  topic, content, shared
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function save(User $actor, LessonNote $note, array $input): LessonNote
    {
        self::authorizeOwner($actor, $note);

        if ($note->status === LessonNote::GENERATING) {
            throw ValidationException::withMessages(['content' => __('lesson_notes.still_generating')]);
        }

        $data = Validator::make($input, [
            'topic' => ['required', 'string', 'min:3', 'max:200'],
            'content' => ['nullable', 'string', 'max:'.LessonNoteHtml::MAX_LENGTH],
            'shared' => ['nullable', 'boolean'],
        ])->validate();

        $content = LessonNoteHtml::clean((string) ($data['content'] ?? ''));
        if ($content === '') {
            throw ValidationException::withMessages(['content' => __('lesson_notes.content_needed')]);
        }

        $edited = $content !== LessonNoteHtml::clean((string) $note->content) || trim($data['topic']) !== $note->topic;

        $note->forceFill([
            'topic' => trim($data['topic']),
            'content' => $content,
            'status' => LessonNote::READY,
            'ai_drafted' => $note->ai_drafted && ! $edited,
            'shared' => (bool) ($data['shared'] ?? false),
            'error' => null,
        ])->save();

        return $note;
    }

    /**
     * @throws AuthorizationException
     */
    public function delete(User $actor, LessonNote $note): void
    {
        self::authorizeOwner($actor, $note);

        self::deleteMaterial($note);
        Audit::record('lesson_note.deleted', $actor, $note, ['topic' => $note->topic]);
        $note->delete();
    }

    public static function deleteMaterial(LessonNote $note): void
    {
        if ($note->material_paths) {
            ScanImages::deletePaths($note->material_paths);
        }

        $note->forceFill(['material_paths' => null, 'materials_deleted_at' => $note->material_names ? now() : null])->save();
    }

    private static function store(UploadedFile $file, int $schoolId): string
    {
        $folder = 'lesson-notes/'.$schoolId;

        if (strtolower($file->getClientOriginalExtension()) === 'pdf' || $file->getMimeType() === 'application/pdf') {
            return (string) Storage::disk('local')->putFileAs($folder, $file, uniqid('material-', true).'.pdf');
        }

        return ScanImages::storeIn($file, $folder);
    }

    /**
     * @throws ValidationException
     */
    private static function checkAi(): void
    {
        if (! AiSpend::configured() || ! AiSpend::withinBudget()) {
            throw ValidationException::withMessages(['topic' => __(AiSpend::configured() ? 'scans.errors.over_budget' : 'scans.errors.not_configured')]);
        }
    }

    /**
     * @throws AuthorizationException
     */
    private static function authorize(User $actor): void
    {
        if ($actor->school_id === null || ! $actor->checkPermissionTo(Permission::LessonNotesUse->value)) {
            throw new AuthorizationException;
        }
    }

    /**
     * @throws AuthorizationException
     */
    private static function authorizeOwner(User $actor, LessonNote $note): void
    {
        self::authorize($actor);

        if ($note->owner_id !== $actor->id || $note->school_id !== $actor->school_id) {
            throw new AuthorizationException;
        }
    }
}
