<?php

// app/Http/Controllers/SbaController.php

namespace App\Http\Controllers;

use App\Actions\Assessment\MarkKnecUpload;
use App\Http\Responses\FormSaved;
use App\Models\Assessment;
use App\Models\LearningArea;
use App\Models\SchoolClass;
use App\Models\User;
use App\Policies\AssessmentPolicy;
use App\Support\Assessment\KeyingSheet;
use App\Support\Assessment\SbaTracker;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The SBA tracker: in one screen, what is missing for SBA in each class and learning area the teacher
 * teaches, against the KNEC deadline that applies; the detail of who is missing what; and the keying
 * sheet, CSV and "uploaded to KNEC" mark for getting the scores into the KNEC portal.
 */
class SbaController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Assessment::class);

        $subjects = SbaTracker::forUser($this->user($request));
        // Most urgent first: the soonest deadline, then those with learners missing.
        usort($subjects, fn (array $a, array $b) => [$a['deadline']?->due_on?->timestamp ?? PHP_INT_MAX, -$a['missing_count']] <=> [$b['deadline']?->due_on?->timestamp ?? PHP_INT_MAX, -$b['missing_count']]);

        return view('sba.index', ['subjects' => $subjects]);
    }

    public function show(Request $request, SchoolClass $class, LearningArea $learningArea): View
    {
        return view('sba.show', ['subject' => $this->subject($request, $class, $learningArea)]);
    }

    public function keyingSheet(Request $request, SchoolClass $class, LearningArea $learningArea): View
    {
        $subject = $this->subject($request, $class, $learningArea);

        return view('sba.keying-sheet', [
            'subject' => $subject,
            'sheet' => KeyingSheet::for($subject),
            'school' => $this->user($request)->school,
        ]);
    }

    public function export(Request $request, SchoolClass $class, LearningArea $learningArea): StreamedResponse
    {
        $subject = $this->subject($request, $class, $learningArea);
        $sheet = KeyingSheet::for($subject);
        $name = 'sba-'.str($class->name.' '.$learningArea->name)->slug().'.csv';

        return response()->streamDownload(function () use ($sheet): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\u{FEFF}"); // Excel reads the names correctly with this mark.
            fputcsv($out, [__('learners.admission_number'), __('sba.keying.name'), ...$sheet['assessments']->map(fn (Assessment $assessment) => $assessment->name)->all()], escape: '');

            foreach ($sheet['learners'] as $learner) {
                fputcsv($out, [
                    $learner->admission_number,
                    $learner->full_name,
                    ...$sheet['assessments']->map(fn (Assessment $assessment) => KeyingSheet::text($sheet['cells'][$learner->id][$assessment->id]))->all(),
                ], escape: '');
            }

            fclose($out);
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function markUploaded(Request $request, SchoolClass $class, LearningArea $learningArea, MarkKnecUpload $mark): FormSaved
    {
        $subject = $this->subject($request, $class, $learningArea);
        $mark->mark($this->user($request), $class, $learningArea, $subject['deadline'], $request->only('uploaded_on'));

        return new FormSaved(__('sba.upload.saved'), route('sba.show', [$class, $learningArea]));
    }

    public function unmarkUploaded(Request $request, SchoolClass $class, LearningArea $learningArea, MarkKnecUpload $mark): FormSaved
    {
        $subject = $this->subject($request, $class, $learningArea);
        $mark->unmark($this->user($request), $class, $learningArea, $subject['deadline']);

        return new FormSaved(__('sba.upload.removed'), route('sba.show', [$class, $learningArea]));
    }

    /**
     * The class + learning area's SBA state, after checking the user records results for it.
     *
     * @return array<string, mixed> SbaTracker::subject()
     */
    private function subject(Request $request, SchoolClass $class, LearningArea $learningArea): array
    {
        Gate::authorize('viewAny', Assessment::class);

        $user = $this->user($request);
        abort_if($learningArea->school_id !== $user->school_id, 404);
        abort_unless(AssessmentPolicy::teaches($user, $class, $learningArea), 403);

        return SbaTracker::subject($class->load('stream'), $learningArea);
    }

    private function user(Request $request): User
    {
        /** @var User $user */
        $user = $request->user();

        return $user;
    }
}
