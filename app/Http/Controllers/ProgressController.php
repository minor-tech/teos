<?php

// app/Http/Controllers/ProgressController.php

namespace App\Http\Controllers;

use App\Enums\Level;
use App\Models\Assessment;
use App\Models\Learner;
use App\Models\LearningArea;
use App\Models\SchoolClass;
use App\Models\User;
use App\Policies\AssessmentPolicy;
use App\Support\Assessment\AssessmentSubjects;
use App\Support\Assessment\ClassProgress;
use App\Support\Assessment\LearnerProgress;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Who needs help: a class + learning area's learners below a level in each strand and with falling
 * results, and each learner's own page (levels per strand, marks over time, attendance), printable.
 */
class ProgressController extends Controller
{
    /** Levels a teacher can ask "who is below...?" for. */
    private const BELOW_CHOICES = ['EE', 'ME', 'AE'];

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Assessment::class);

        $user = $this->user($request);
        $subjects = AssessmentSubjects::options($user);
        $subject = (string) $request->query('subject', '');
        if (! isset($subjects[$subject])) {
            $subject = (string) array_key_first($subjects);
        }

        $below = in_array($request->query('below'), self::BELOW_CHOICES, true) ? Level::from((string) $request->query('below')) : Level::Meeting;
        $class = null;
        $area = null;
        $progress = null;

        if ($subject !== '') {
            [$classId, $areaId] = array_map('intval', explode('-', $subject));
            $class = SchoolClass::acrossSchools()->with('stream')->findOrFail($classId);
            $area = LearningArea::acrossSchools()->findOrFail($areaId);
            $progress = ClassProgress::for($class, $area, $below);
        }

        return view('progress.index', [
            'subjects' => $subjects,
            'subject' => $subject,
            'below' => $below,
            'belowChoices' => array_combine(self::BELOW_CHOICES, array_map(fn (string $level) => __('progress.below_option', ['level' => Level::from($level)->label()]), self::BELOW_CHOICES)),
            'class' => $class,
            'area' => $area,
            'progress' => $progress,
        ]);
    }

    public function learner(Request $request, Learner $learner): View
    {
        return view('progress.learner', $this->learnerData($request, $learner));
    }

    public function print(Request $request, Learner $learner): View
    {
        return view('progress.print', [...$this->learnerData($request, $learner), 'school' => $this->user($request)->school]);
    }

    /**
     * @return array{learner: Learner, progress: array<string, mixed>}
     */
    private function learnerData(Request $request, Learner $learner): array
    {
        (new AssessmentPolicy)->viewProgress($this->user($request), $learner)->authorize();

        $learner->loadMissing(['currentClass.schoolClass' => fn ($query) => $query->withoutGlobalScopes()->with('stream')]);
        $year = $learner->currentClass->year ?? now()->year;

        return ['learner' => $learner, 'progress' => LearnerProgress::for($learner, $year)];
    }

    private function user(Request $request): User
    {
        /** @var User $user */
        $user = $request->user();

        return $user;
    }
}
