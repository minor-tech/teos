<?php

// app/Actions/Assessment/MarkKnecUpload.php

namespace App\Actions\Assessment;

use App\Models\KnecUpload;
use App\Models\LearningArea;
use App\Models\SbaScheduleEntry;
use App\Models\SchoolClass;
use App\Models\User;
use App\Support\Assessment\SbaTracker;
use App\Support\Audit;
use App\Support\CurrentSchool;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * The teacher marks a schedule entry's scores for a class (and learning area) as uploaded to the KNEC CBA
 * portal, with the date, or takes the mark back. One mark per entry, class and learning area; the tracker
 * then shows "Uploaded to KNEC" and the reminders stop.
 */
class MarkKnecUpload
{
    /**
     * @param  array<string, mixed>  $input  uploaded_on (Y-m-d, not in the future)
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function mark(User $actor, SbaScheduleEntry $entry, SchoolClass $class, ?LearningArea $area, array $input): KnecUpload
    {
        $this->authorize($actor, $entry, $class, $area);

        $data = Validator::make($input, [
            'uploaded_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:today', 'after:'.now()->subYear()->toDateString()],
        ])->validate();

        return app(CurrentSchool::class)->runFor($class->school_id, function () use ($actor, $entry, $class, $area, $data): KnecUpload {
            $upload = self::find($entry, $class, $area) ?? new KnecUpload;
            $upload->forceFill([
                'school_id' => $class->school_id,
                'owner_id' => $class->owner_id,
                'school_class_id' => $class->id,
                'learning_area_id' => $area?->id,
                'sba_schedule_entry_id' => $entry->id,
                'uploaded_on' => $data['uploaded_on'],
                'uploaded_by' => $actor->id,
            ])->save();

            Audit::record('knec_upload.marked', $actor, $upload, ['class' => $class->name, 'learning_area' => $area?->name, 'entry' => $entry->id, 'uploaded_on' => $data['uploaded_on']]);

            return $upload;
        });
    }

    /**
     * @throws AuthorizationException
     */
    public function unmark(User $actor, SbaScheduleEntry $entry, SchoolClass $class, ?LearningArea $area): void
    {
        $this->authorize($actor, $entry, $class, $area);

        $upload = self::find($entry, $class, $area);
        if ($upload !== null) {
            Audit::record('knec_upload.unmarked', $actor, $upload, ['class' => $class->name, 'learning_area' => $area?->name, 'entry' => $entry->id]);
            $upload->delete();
        }
    }

    public static function find(SbaScheduleEntry $entry, SchoolClass $class, ?LearningArea $area): ?KnecUpload
    {
        return KnecUpload::acrossSchools()
            ->where('sba_schedule_entry_id', $entry->id)
            ->where('school_class_id', $class->id)
            ->where('learning_area_id', $area?->id)
            ->first();
    }

    /**
     * @throws AuthorizationException
     */
    private function authorize(User $actor, SbaScheduleEntry $entry, SchoolClass $class, ?LearningArea $area): void
    {
        if (! SbaTracker::canWork($actor, $class, $area) || ! SbaTracker::fits($entry, $class, $area)) {
            throw new AuthorizationException;
        }
    }
}
