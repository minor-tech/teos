<?php

// app/Http/Controllers/CatController.php

namespace App\Http\Controllers;

use App\Actions\Assessment\ManageAssessments;
use App\Enums\AssessmentType;
use App\Enums\Scoring;
use App\Http\Responses\FormSaved;
use App\Models\Assessment;
use App\Models\User;
use App\Support\Assessment\AssessmentSubjects;
use App\Support\SchoolCalendar;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * CATs: the teacher's continuous assessment tests, and a quick-create preset (class and learning area, marks out
 * of, date; the name "CAT 2" is worked out when left blank). A CAT is an assessment of type CAT scored with marks,
 * so entering the marks, scanning a mark sheet and the results are the assessment's own.
 */
class CatController extends Controller
{
    public const DEFAULT_OUT_OF = 30;

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Assessment::class);

        $user = $this->user($request);
        $subject = (string) $request->query('subject', '');

        return view('assessments.cats', [
            'cats' => AssessmentSubjects::assessments($user, $subject, AssessmentType::Cat)->paginate((int) config('teos.pagination.per_page'))->withQueryString(),
            'subjects' => AssessmentSubjects::options($user),
            'subject' => $subject,
            'outOf' => self::DEFAULT_OUT_OF,
        ]);
    }

    public function store(Request $request, ManageAssessments $manage, SchoolCalendar $calendar): FormSaved
    {
        $input = $request->only(['subject', 'name', 'assessed_on', 'out_of']);
        $input['type'] = AssessmentType::Cat->value;
        $input['scoring'] = Scoring::Marks->value;
        $input['name'] = trim((string) ($input['name'] ?? '')) ?: self::nextName((string) ($input['subject'] ?? ''), $calendar);

        $cat = $manage->save($this->user($request), $input);

        return new FormSaved(__('assessments.created', ['name' => $cat->name]), route('assessments.show', $cat));
    }

    /**
     * "CAT 3": one more than the CATs of the class and learning area this term (or this year on holiday).
     */
    private static function nextName(string $subject, SchoolCalendar $calendar): string
    {
        if (preg_match('/^(\d+)-(\d+)$/', $subject, $match) !== 1) {
            return __('assessments.cats.name', ['number' => 1]);
        }

        $term = $calendar->currentTerm();
        $count = Assessment::query()
            ->where('school_class_id', (int) $match[1])
            ->where('learning_area_id', (int) $match[2])
            ->where('type', AssessmentType::Cat->value)
            ->when($term !== null, fn ($query) => $query->where('term_id', $term->id), fn ($query) => $query->whereYear('assessed_on', now()->year))
            ->count();

        return __('assessments.cats.name', ['number' => $count + 1]);
    }

    private function user(Request $request): User
    {
        /** @var User $user */
        $user = $request->user();

        return $user;
    }
}
