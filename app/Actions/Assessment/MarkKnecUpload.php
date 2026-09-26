<?php

// app/Actions/Assessment/MarkKnecUpload.php

namespace App\Actions\Assessment;

use App\Models\KnecUpload;
use App\Models\LearningArea;
use App\Models\SbaDeadline;
use App\Models\SchoolClass;
use App\Models\User;
use App\Policies\AssessmentPolicy;
use App\Support\Audit;
use App\Support\CurrentSchool;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * The teacher marks a class + learning area's SBA as keyed into the KNEC portal (with the date), or
 * takes the mark back. One mark per class, learning area and deadline; the tracker then shows it done.
 */
class MarkKnecUpload
{
    /**
     * @param  array<string, mixed>  $input  uploaded_on (Y-m-d, not in the future)
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function mark(User $actor, SchoolClass $class, LearningArea $area, ?SbaDeadline $deadline, array $input): KnecUpload
    {
        $this->authorize($actor, $class, $area);

        $data = Validator::make($input, [
            'uploaded_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:today', 'after:'.now()->subYear()->toDateString()],
        ])->validate();

        return app(CurrentSchool::class)->runFor($class->school_id, function () use ($actor, $class, $area, $deadline, $data): KnecUpload {
            $upload = self::find($class, $area, $deadline) ?? new KnecUpload;
            $upload->forceFill([
                'school_id' => $class->school_id,
                'owner_id' => $class->owner_id,
                'school_class_id' => $class->id,
                'learning_area_id' => $area->id,
                'sba_deadline_id' => $deadline?->id,
                'uploaded_on' => $data['uploaded_on'],
                'uploaded_by' => $actor->id,
            ])->save();

            Audit::record('knec_upload.marked', $actor, $upload, ['class' => $class->name, 'learning_area' => $area->name, 'uploaded_on' => $data['uploaded_on']]);

            return $upload;
        });
    }

    /**
     * @throws AuthorizationException
     */
    public function unmark(User $actor, SchoolClass $class, LearningArea $area, ?SbaDeadline $deadline): void
    {
        $this->authorize($actor, $class, $area);

        $upload = self::find($class, $area, $deadline);
        if ($upload !== null) {
            Audit::record('knec_upload.unmarked', $actor, $upload, ['class' => $class->name, 'learning_area' => $area->name]);
            $upload->delete();
        }
    }

    public static function find(SchoolClass $class, LearningArea $area, ?SbaDeadline $deadline): ?KnecUpload
    {
        return KnecUpload::acrossSchools()
            ->where('school_class_id', $class->id)
            ->where('learning_area_id', $area->id)
            ->where('sba_deadline_id', $deadline?->id)
            ->first();
    }

    /**
     * @throws AuthorizationException
     */
    private function authorize(User $actor, SchoolClass $class, LearningArea $area): void
    {
        if ($class->school_id !== $actor->school_id || $area->school_id !== $actor->school_id || ! AssessmentPolicy::teaches($actor, $class, $area)) {
            throw new AuthorizationException;
        }
    }
}
