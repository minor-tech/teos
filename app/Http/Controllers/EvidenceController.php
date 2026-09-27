<?php

// app/Http/Controllers/EvidenceController.php

namespace App\Http\Controllers;

use App\Actions\Assessment\ManageEvidence;
use App\Http\Responses\FormSaved;
use App\Models\Assessment;
use App\Models\SbaEvidence;
use App\Models\SchoolClass;
use App\Models\User;
use App\Support\Attendance\ClassRoll;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Evidence photos on an SBA assessment: the list and upload form, each photo (only through TEOS, for
 * whoever records results for the assessment; another school's answers 404), and delete.
 */
class EvidenceController extends Controller
{
    public function index(Request $request, Assessment $assessment): View
    {
        Gate::authorize('update', $assessment);

        $class = SchoolClass::acrossSchools()->with('stream')->findOrFail($assessment->school_class_id);

        return view('assessments.evidence', [
            'assessment' => $assessment,
            'class' => $class,
            'evidence' => SbaEvidence::query()->where('assessment_id', $assessment->id)->with('learner')->latest('id')->paginate((int) config('teos.pagination.per_page')),
            'learners' => ClassRoll::learners($class)->mapWithKeys(fn ($learner) => [$learner->id => $learner->full_name.' · '.$learner->admission_number])->all(),
            'max' => ManageEvidence::MAX_PER_ASSESSMENT,
        ]);
    }

    public function store(Request $request, Assessment $assessment, ManageEvidence $manage): FormSaved
    {
        $added = $manage->add($this->user($request), $assessment, $request->only(['photos', 'learner_id', 'caption']));

        return new FormSaved(trans_choice('sba.evidence.added', $added, ['count' => $added]), route('assessments.evidence', $assessment));
    }

    public function show(SbaEvidence $evidence): StreamedResponse
    {
        Gate::authorize('update', Assessment::query()->findOrFail($evidence->assessment_id));
        abort_unless(Storage::disk('local')->exists($evidence->path), 404);

        return Storage::disk('local')->response($evidence->path, 'evidence-'.$evidence->id.'.'.pathinfo($evidence->path, PATHINFO_EXTENSION), [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=86400',
        ]);
    }

    public function destroy(Request $request, SbaEvidence $evidence, ManageEvidence $manage): FormSaved
    {
        $assessmentId = $evidence->assessment_id;
        $manage->delete($this->user($request), $evidence);

        return new FormSaved(__('sba.evidence.deleted'), route('assessments.evidence', $assessmentId));
    }

    private function user(Request $request): User
    {
        /** @var User $user */
        $user = $request->user();

        return $user;
    }
}
