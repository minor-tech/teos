<?php

// app/Http/Controllers/SbaController.php

namespace App\Http\Controllers;

use App\Models\Assessment;
use App\Models\LearningArea;
use App\Models\SchoolClass;
use App\Models\User;
use App\Policies\AssessmentPolicy;
use App\Support\Assessment\SbaTracker;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * The SBA tracker: in one screen, what is missing for SBA in each class and learning area the teacher
 * teaches, against the KNEC deadline that applies; and the detail of who is missing what.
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
        Gate::authorize('viewAny', Assessment::class);

        $user = $this->user($request);
        abort_if($learningArea->school_id !== $user->school_id, 404);
        abort_unless(AssessmentPolicy::teaches($user, $class, $learningArea), 403);

        return view('sba.show', ['subject' => SbaTracker::subject($class->load('stream'), $learningArea)]);
    }

    private function user(Request $request): User
    {
        /** @var User $user */
        $user = $request->user();

        return $user;
    }
}
