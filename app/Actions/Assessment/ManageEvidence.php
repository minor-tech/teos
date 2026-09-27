<?php

// app/Actions/Assessment/ManageEvidence.php

namespace App\Actions\Assessment;

use App\Models\Assessment;
use App\Models\Learner;
use App\Models\SbaEvidence;
use App\Models\SchoolClass;
use App\Models\User;
use App\Support\Attendance\ClassRoll;
use App\Support\Audit;
use App\Support\CurrentSchool;
use App\Support\Scans\ScanImages;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Evidence for an SBA assessment (the circular asks schools to keep records and evidence): photos of
 * learners' work or scored sheets, optionally for one learner, with a short caption. Same photo rules as
 * scans (JPEG/PNG/WebP, shrunk and turned upright, on the private disk) but kept until the teacher deletes
 * them. Only whoever records results for the assessment adds or removes them.
 */
class ManageEvidence
{
    /** Photos one assessment may hold. */
    public const MAX_PER_ASSESSMENT = 60;

    /**
     * @param  array<string, mixed>  $input  photos[], learner_id, caption
     * @return int photos added
     *
     * @throws ValidationException
     */
    public function add(User $actor, Assessment $assessment, array $input): int
    {
        Gate::forUser($actor)->authorize('update', $assessment);

        $data = Validator::make($input, [
            'photos' => ['required', 'array', 'max:'.(int) config('teos.scans.max_pages')],
            'photos.*' => ['file', 'mimes:jpg,jpeg,png,webp', 'max:'.(int) config('teos.scans.max_photo_kb')],
            'learner_id' => ['nullable', 'integer'],
            'caption' => ['nullable', 'string', 'max:120'],
        ], ['photos.required' => __('sba.evidence.need_photos')])->validate();

        $learnerId = isset($data['learner_id']) && $data['learner_id'] !== '' ? (int) $data['learner_id'] : null;
        if ($learnerId !== null && ! ClassRoll::learners(SchoolClass::acrossSchools()->findOrFail($assessment->school_class_id))->contains(fn (Learner $learner) => $learner->id === $learnerId)) {
            throw ValidationException::withMessages(['learner_id' => __('sba.evidence.not_in_class')]);
        }

        /** @var list<UploadedFile> $photos */
        $photos = array_values($data['photos']);
        if (SbaEvidence::acrossSchools()->where('assessment_id', $assessment->id)->count() + count($photos) > self::MAX_PER_ASSESSMENT) {
            throw ValidationException::withMessages(['photos' => __('sba.evidence.too_many', ['max' => self::MAX_PER_ASSESSMENT])]);
        }

        app(CurrentSchool::class)->runFor($assessment->school_id, function () use ($actor, $assessment, $photos, $learnerId, $data): void {
            DB::transaction(function () use ($actor, $assessment, $photos, $learnerId, $data): void {
                foreach ($photos as $photo) {
                    $path = ScanImages::storeIn($photo, 'sba-evidence/'.$assessment->school_id);

                    (new SbaEvidence)->forceFill([
                        'school_id' => $assessment->school_id,
                        'owner_id' => $assessment->owner_id,
                        'assessment_id' => $assessment->id,
                        'learner_id' => $learnerId,
                        'path' => $path,
                        'size' => (int) Storage::disk('local')->size($path),
                        'caption' => trim((string) ($data['caption'] ?? '')) ?: null,
                        'uploaded_by' => $actor->id,
                    ])->save();
                }
            });
        });

        Audit::record('sba_evidence.added', $actor, $assessment, ['photos' => count($photos)]);

        return count($photos);
    }

    public function delete(User $actor, SbaEvidence $evidence): void
    {
        $assessment = Assessment::acrossSchools()->findOrFail($evidence->assessment_id);
        Gate::forUser($actor)->authorize('update', $assessment);

        Audit::record('sba_evidence.deleted', $actor, $assessment, ['evidence_id' => $evidence->id]);
        $path = $evidence->path;
        $evidence->delete();
        Storage::disk('local')->delete($path);
    }
}
