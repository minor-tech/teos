<?php

// app/Http/Controllers/ScanController.php

namespace App\Http\Controllers;

use App\Actions\Learners\ImportLearners;
use App\Actions\Scans\ManageScan;
use App\Actions\Scans\SaveScan;
use App\Actions\Scans\StartScan;
use App\Enums\ScanKind;
use App\Enums\ScanStatus;
use App\Http\Responses\FormSaved;
use App\Models\Learner;
use App\Models\Scan;
use App\Models\User;
use App\Services\Ai\AiSpend;
use App\Support\Learners\ManagedClasses;
use App\Support\Scans\ScanAllowance;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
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

        return view('scans.create', [
            'kind' => $kind,
            'configured' => AiSpend::configured(),
            'withinBudget' => AiSpend::withinBudget(),
            'remaining' => ScanAllowance::remaining($user),
            'perTerm' => ScanAllowance::perTerm(),
            'classes' => $kind === ScanKind::ClassList ? ManagedClasses::options($user) : [],
            'classId' => $request->integer('class') ?: null,
            'canAddLearners' => Gate::allows('create', Learner::class),
        ]);
    }

    public function store(Request $request, StartScan $start): FormSaved
    {
        $scan = $start->handle($this->user($request), [
            ...$request->only(['kind', 'class_id']),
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
