<?php

// app/Http/Controllers/ReportController.php

namespace App\Http\Controllers;

use App\Actions\Forms\ReportComments;
use App\Http\Responses\FormSaved;
use App\Models\LearningArea;
use App\Models\SchoolClass;
use App\Models\TeachingAssignment;
use App\Models\User;
use App\Support\Attendance\ClassRoll;
use App\Support\Forms\FormAccess;
use App\Support\Forms\FormCatalog;
use App\Support\Forms\FormDraftExtras;
use App\Support\Forms\ReportAreas;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Termly reports for everyone who writes them: the class teacher's classes (the whole report, in Forms), and each
 * subject teacher's learning areas with "12 of 40 comments approved"; the comments page for one class and area
 * (the learner's level and marks, the comment to write or approve, AI drafts for the ones not approved).
 */
class ReportController extends Controller
{
    public function index(Request $request): View
    {
        $user = $this->user($request);
        abort_unless(FormAccess::canUse($user), 403);
        $term = ReportAreas::term($request->filled('term') ? $request->integer('term') : null);

        $pairs = TeachingAssignment::query()
            ->where('teacher_id', $user->id)
            ->whereHas('schoolClass', fn ($query) => $query->where('year', now()->year))
            ->with(['schoolClass.stream', 'learningArea'])
            ->get()
            ->filter(fn (TeachingAssignment $pair) => $pair->schoolClass !== null && $pair->learningArea !== null)
            ->sortBy(fn (TeachingAssignment $pair) => $pair->schoolClass->name.' '.$pair->learningArea->name)
            ->values();

        $progress = [];
        foreach ($pairs->groupBy('school_class_id') as $classId => $classPairs) {
            $documents = ReportComments::current($classPairs->first()->schoolClass, $term);
            foreach ($classPairs as $pair) {
                $progress[$pair->id] = [
                    'approved' => $documents->filter(fn ($document) => $document->data['areas'][$pair->learning_area_id]['approved'] ?? false)->count(),
                    'total' => ClassRoll::learners($pair->schoolClass)->count(),
                ];
            }
        }

        $classes = SchoolClass::query()->with('stream')->where('year', now()->year)->get()
            ->filter(fn (SchoolClass $class) => FormAccess::canPrepare($user, $class))
            ->sortBy('name')
            ->values();

        return view('reports.index', [
            'pairs' => $pairs,
            'progress' => $progress,
            'classes' => $classes,
            'term' => $term,
            'terms' => ReportAreas::terms(),
        ]);
    }

    public function comments(Request $request, SchoolClass $class, int $area, ReportComments $reports): View
    {
        $learningArea = LearningArea::acrossSchools()->findOrFail($area);
        $term = ReportAreas::term($request->filled('term') ? $request->integer('term') : null);
        $documents = $reports->documents($this->user($request), $class, $learningArea, $term);
        $learners = ClassRoll::learners($class);

        return view('reports.comments', [
            'class' => $class->load('stream'),
            'area' => $learningArea,
            'term' => $term,
            'learners' => $learners,
            'documents' => $documents,
            'results' => ReportAreas::classResults($class, $learningArea->id, $class->year, $term, $learners->modelKeys()),
            'maxLength' => FormDraftExtras::AREA_COMMENT_LENGTH,
            'reportName' => __('forms.catalog.'.FormCatalog::TERMLY_REPORT.'.name'),
        ]);
    }

    public function save(Request $request, SchoolClass $class, int $area, ReportComments $reports): FormSaved
    {
        $learningArea = LearningArea::acrossSchools()->findOrFail($area);
        $term = ReportAreas::term($request->filled('term') ? $request->integer('term') : null);
        $approved = $reports->save($this->user($request), $class, $learningArea, $term, (array) $request->input('comments', []));

        return new FormSaved(
            __('forms.report.comments_saved', ['approved' => $approved, 'total' => ClassRoll::learners($class)->count()]),
            route('reports.comments', array_filter(['class' => $class->id, 'area' => $learningArea->id, 'term' => $term?->id])),
        );
    }

    public function draft(Request $request, SchoolClass $class, int $area, ReportComments $reports): FormSaved
    {
        $learningArea = LearningArea::acrossSchools()->findOrFail($area);
        $term = ReportAreas::term($request->filled('term') ? $request->integer('term') : null);
        $count = $reports->draft($this->user($request), $class, $learningArea, $term);

        return new FormSaved(
            trans_choice('forms.drafting_class', $count, ['count' => $count]),
            route('reports.comments', array_filter(['class' => $class->id, 'area' => $learningArea->id, 'term' => $term?->id])),
            'info',
        );
    }

    private function user(Request $request): User
    {
        /** @var User $user */
        $user = $request->user();

        return $user;
    }
}
