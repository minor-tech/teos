<?php

// app/Http/Controllers/ScanController.php

namespace App\Http\Controllers;

use App\Actions\Learners\ImportLearners;
use App\Actions\Scans\ManageScan;
use App\Actions\Scans\SaveScan;
use App\Actions\Scans\StartScan;
use App\Enums\AttendanceStatus;
use App\Enums\ScanKind;
use App\Enums\ScanStatus;
use App\Http\Responses\FormSaved;
use App\Models\Assessment;
use App\Models\AttendanceRegister;
use App\Models\Learner;
use App\Models\Scan;
use App\Models\User;
use App\Services\Ai\AiSpend;
use App\Support\Attendance\ClassRoll;
use App\Support\Attendance\Register;
use App\Support\Attendance\RegisterMatcher;
use App\Support\Learners\ManagedClasses;
use App\Support\Scans\MarkScanReview;
use App\Support\Scans\ScanAllowance;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * "Photograph -> AI reads -> teacher reviews -> save". The photo page, the "reading…" page that
 * turns into the review once read, and the teacher's own list of scans.
 */
class ScanController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('create', Scan::class);

        return view('scans.index', [
            'scans' => Scan::query()
                ->where('user_id', $this->user($request)->id)
                ->whereNotIn('status', [ScanStatus::Cancelled->value])
                ->latest('id')
                ->paginate((int) config('teos.pagination.per_page')),
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', Scan::class);

        $user = $this->user($request);
        $kind = ScanKind::tryFrom((string) $request->query('kind')) ?? ScanKind::ClassList;
        $assessment = $kind->fillsMarks() ? StartScan::marksAssessment($user, $request->query('assessment'))->load(['schoolClass.stream', 'learningArea']) : null;

        return view('scans.create', [
            'assessment' => $assessment,
            'maxPages' => $kind->maxPages(),
            'kind' => $kind,
            'configured' => AiSpend::configured(),
            'blocked' => AiSpend::blockedHere(),
            'withinBudget' => AiSpend::withinBudget(),
            'remaining' => ScanAllowance::remaining($user),
            'perTerm' => ScanAllowance::perTerm(),
            'classes' => match ($kind) {
                ScanKind::ClassList => ManagedClasses::options($user),
                ScanKind::Register => Register::options($user),
                ScanKind::MarkSheet, ScanKind::ScriptCover => [],
            },
            'classId' => $request->integer('class') ? $request->integer('class').($kind === ScanKind::Register && $request->integer('area') ? ':'.$request->integer('area') : '') : null,
            'date' => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $request->query('date')) === 1 ? (string) $request->query('date') : now()->toDateString(),
            'canUse' => match ($kind) {
                ScanKind::ClassList => Gate::allows('create', Learner::class),
                ScanKind::Register => Gate::allows('viewAny', AttendanceRegister::class),
                ScanKind::MarkSheet, ScanKind::ScriptCover => true,
            },
            'fallbackUrl' => match ($kind) {
                ScanKind::ClassList => route('learners.import', ['via' => 'paste', 'class' => $request->integer('class') ?: null]),
                ScanKind::Register => $request->integer('class') ? route('attendance.show', array_filter(['class' => $request->integer('class'), 'area' => $request->integer('area') ?: null, 'date' => $request->query('date')])) : route('attendance.index'),
                ScanKind::MarkSheet, ScanKind::ScriptCover => route('assessments.show', $assessment),
            },
        ]);
    }

    public function store(Request $request, StartScan $start): FormSaved
    {
        $scan = $start->handle($this->user($request), [
            ...$request->only(['kind', 'class_id', 'date', 'assessment_id']),
            'photos' => $request->file('photos', []),
        ]);

        return new FormSaved(__('scans.sent'), route('scans.show', $scan), 'info');
    }

    public function show(Request $request, Scan $scan, ImportLearners $import): View
    {
        Gate::authorize('view', $scan);

        $data = ['scan' => $scan];

        if ($scan->status === ScanStatus::Ready && $scan->kind === ScanKind::ClassList) {
            $user = $this->user($request);
            $rows = $import->review($user, $import->draft($scan->result['rows'] ?? []));

            $data += [
                'class' => ManagedClasses::find($user, $scan->contextValue('class_id')),
                'rows' => $rows,
                'columns' => LearnerImportController::reviewColumns(),
                'toSave' => count(array_filter($rows, fn (array $row) => $row['skip'] === null)),
                'doubtfulRows' => count(array_filter($rows, fn (array $row) => $row['doubtful'] !== [])),
            ];
        }

        if ($scan->status === ScanStatus::Ready && $scan->kind === ScanKind::Register) {
            $register = Register::forScan($this->user($request), $scan);
            $class = $register?->class;
            $learners = $class ? ClassRoll::learners($class) : collect();
            $matched = RegisterMatcher::match($learners, $scan->result['rows'] ?? []);

            $data += [
                'class' => $class,
                'register' => $register,
                'date' => Carbon::parse((string) $scan->contextValue('date')),
                'unmatched' => $matched['unmatched'],
                'columns' => [
                    ['key' => 'learner_id', 'label' => __('attendance.print.name'), 'type' => 'static', 'span' => 4, 'wide' => 8],
                    ['key' => 'status', 'label' => __('attendance.mark'), 'type' => 'select', 'options' => AttendanceStatus::options(), 'span' => 2, 'wide' => 4],
                ],
                'rows' => $learners->map(fn ($learner) => [
                    'line' => null,
                    'cells' => ['learner_id' => (string) $learner->id, 'learner_id_label' => $learner->full_name, 'status' => $matched['marks'][$learner->id]['status']->value],
                    'doubtful' => $matched['marks'][$learner->id]['doubtful'] ? ['status'] : [],
                    'problems' => [],
                    'skip' => null,
                ])->values()->all(),
            ];
        }

        if ($scan->status === ScanStatus::Ready && $scan->kind->fillsMarks()) {
            $assessment = Assessment::acrossSchools()->where('school_id', $scan->school_id)->find((int) $scan->contextValue('assessment_id'));

            if ($assessment !== null) {
                $review = MarkScanReview::for($scan, $assessment->load(['schoolClass.stream', 'learningArea']));
                $data += [
                    'assessment' => $assessment,
                    'rows' => $review['rows'],
                    'unmatched' => $review['unmatched'],
                    'doubtfulRows' => count(array_filter($review['rows'], fn (array $row) => $row['doubtful'] !== [])),
                    'columns' => [
                        ['key' => 'learner_id', 'label' => __('attendance.print.name'), 'type' => 'static', 'span' => 4, 'wide' => 9],
                        ['key' => 'mark', 'label' => __('assessments.mark_out_of', ['out_of' => $assessment->out_of]), 'span' => 2, 'wide' => 3, 'maxlength' => 10, 'inputmode' => 'decimal'],
                    ],
                ];
            }
        }

        return view('scans.show', $data);
    }

    /**
     * Polled by the "reading…" page every few seconds.
     */
    public function status(Scan $scan): JsonResponse
    {
        Gate::authorize('view', $scan);

        return response()->json(['status' => $scan->status->value, 'in_progress' => $scan->status->inProgress()]);
    }

    public function confirm(Request $request, Scan $scan, SaveScan $save): FormSaved
    {
        $message = $save->handle($this->user($request), $scan, $request->only(['rows']));

        return new FormSaved($message, match ($scan->kind) {
            ScanKind::ClassList => route('learners.index', ['class' => $scan->contextValue('class_id')]),
            ScanKind::Register => route('attendance.index'),
            ScanKind::MarkSheet, ScanKind::ScriptCover => route('assessments.results', (int) $scan->contextValue('assessment_id')),
        });
    }

    public function retry(Request $request, Scan $scan, ManageScan $manage): FormSaved
    {
        $manage->retry($this->user($request), $scan);

        return new FormSaved(__('scans.sent'), route('scans.show', $scan), 'info');
    }

    public function destroy(Request $request, Scan $scan, ManageScan $manage): FormSaved
    {
        $manage->cancel($this->user($request), $scan);

        return new FormSaved(__('scans.cancelled'), route('scans.index'), 'info');
    }

    private function user(Request $request): User
    {
        /** @var User $user */
        $user = $request->user();

        return $user;
    }
}
