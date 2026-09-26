<?php

// app/Actions/Scans/StartScan.php

namespace App\Actions\Scans;

use App\Enums\ScanKind;
use App\Enums\ScanStatus;
use App\Enums\Scoring;
use App\Jobs\ReadScan;
use App\Models\Assessment;
use App\Models\Learner;
use App\Models\Scan;
use App\Models\User;
use App\Services\Ai\AiSpend;
use App\Support\Attendance\Register;
use App\Support\Attendance\RegisterDays;
use App\Support\Learners\ManagedClasses;
use App\Support\Scans\ScanAllowance;
use App\Support\Scans\ScanImages;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * A teacher sends photos to be read: checks what they're for, that scanning is set up and within
 * the budget and the teacher's allowance, stores the photos privately and queues the reading.
 */
class StartScan
{
    /**
     * @param  array<string, mixed>  $input  kind, class_id, date (registers), photos[]
     *
     * @throws ValidationException
     */
    public function handle(User $actor, array $input): Scan
    {
        Gate::forUser($actor)->authorize('create', Scan::class);

        $maxPages = ScanKind::tryFrom((string) ($input['kind'] ?? ''))?->maxPages() ?? (int) config('teos.scans.max_pages');

        $data = Validator::make($input, [
            'kind' => ['required', Rule::enum(ScanKind::class)],
            'photos' => ['required', 'array', 'min:1', 'max:'.$maxPages],
            'photos.*' => ['file', 'mimes:jpg,jpeg,png,webp', 'max:'.(int) config('teos.scans.max_photo_kb')],
            // A class id, or for a register "class:learning area" (see Register::key()).
            'class_id' => ['nullable', 'regex:/^\d+(:\d+)?$/'],
            'date' => ['nullable', 'date_format:Y-m-d'],
            'assessment_id' => ['nullable', 'integer'],
        ], [
            'photos.required' => __('scans.photos_required'),
            'photos.max' => __('scans.too_many_photos', ['max' => $maxPages]),
            'photos.*.mimes' => __('scans.photo_type'),
            'photos.*.max' => __('scans.photo_too_big'),
        ])->validate();

        if (AiSpend::blockedHere()) {
            throw ValidationException::withMessages(['photos' => __('scans.errors.test_mode')]);
        }

        $kind = ScanKind::from($data['kind']);
        $context = $this->context($actor, $kind, $data);

        if (! AiSpend::configured()) {
            throw ValidationException::withMessages(['photos' => __('scans.errors.not_configured')]);
        }

        if (! AiSpend::withinBudget()) {
            throw ValidationException::withMessages(['photos' => __('scans.errors.over_budget')]);
        }

        /** @var list<UploadedFile> $photos */
        $photos = array_values($data['photos']);

        if (ScanAllowance::remaining($actor) < count($photos)) {
            throw ValidationException::withMessages(['photos' => __('scans.allowance_used', ['remaining' => ScanAllowance::remaining($actor), 'total' => ScanAllowance::perTerm()])]);
        }

        $scan = (new Scan)->forceFill([
            'school_id' => $actor->school_id,
            'user_id' => $actor->id,
            'kind' => $kind->value,
            'status' => ScanStatus::Waiting->value,
            'context' => $context,
            'pages' => count($photos),
            'images' => array_map(fn (UploadedFile $photo) => ScanImages::store($photo, (int) $actor->school_id), $photos),
        ]);
        $scan->save();

        ReadScan::dispatch($scan->id);

        return $scan->refresh();
    }

    /**
     * What the scan is for, checked for this kind.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     *
     * @throws ValidationException
     */
    private function context(User $actor, ScanKind $kind, array $data): array
    {
        return match ($kind) {
            ScanKind::ClassList => (function () use ($actor, $data): array {
                Gate::forUser($actor)->authorize('create', Learner::class);

                $class = ManagedClasses::find($actor, $data['class_id'] ?? null)
                    ?? throw ValidationException::withMessages(['class_id' => __('learners.class_invalid')]);

                return ['class_id' => $class->id];
            })(),
            ScanKind::Register => (function () use ($actor, $data): array {
                // class_id names the register: "7" (the Class register) or "7:12" (class 7, learning area 12).
                $register = Register::fromKey($actor, $data['class_id'] ?? null)
                    ?? throw ValidationException::withMessages(['class_id' => __('attendance.register_invalid')]);

                $date = Carbon::createFromFormat('Y-m-d', (string) ($data['date'] ?? now()->toDateString()))->startOfDay();
                if (($problem = app(RegisterDays::class)->problem($register->class, $date)) !== null) {
                    throw ValidationException::withMessages(['date' => $problem]);
                }

                return ['class_id' => $register->class->id, 'area_id' => $register->area?->id, 'date' => $date->toDateString()];
            })(),
            ScanKind::MarkSheet, ScanKind::ScriptCover => (function () use ($actor, $data): array {
                $assessment = self::marksAssessment($actor, $data['assessment_id'] ?? null);

                return ['assessment_id' => $assessment->id, 'out_of' => $assessment->out_of];
            })(),
        };
    }

    /**
     * The marks assessment a mark sheet, script covers or a mark list file fills.
     *
     * @throws ValidationException
     */
    public static function marksAssessment(User $actor, mixed $assessmentId): Assessment
    {
        $assessment = Assessment::acrossSchools()->where('school_id', $actor->school_id)->find((int) $assessmentId);

        if ($assessment === null || $assessment->scoring !== Scoring::Marks) {
            throw ValidationException::withMessages(['assessment_id' => __('assessments.not_marks')]);
        }

        Gate::forUser($actor)->authorize('update', $assessment);

        return $assessment;
    }
}
