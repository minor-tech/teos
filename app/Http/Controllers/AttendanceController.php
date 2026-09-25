<?php

// app/Http/Controllers/AttendanceController.php

namespace App\Http\Controllers;

use App\Actions\Attendance\SaveRegister;
use App\Enums\AttendanceStatus;
use App\Http\Responses\FormSaved;
use App\Models\AttendanceChange;
use App\Models\AttendanceMark;
use App\Models\AttendanceRegister;
use App\Models\SchoolClass;
use App\Models\User;
use App\Support\Attendance\AttendanceTotals;
use App\Support\Attendance\ClassRoll;
use App\Support\Attendance\RegisterDays;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The daily register: the teacher's classes with today's state, one-tap marking, totals worked
 * out for a week, month or term, and the monthly register to print or export.
 */
class AttendanceController extends Controller
{
    public function __construct(private RegisterDays $days) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', AttendanceRegister::class);

        $user = $this->user($request);
        $classes = ClassRoll::classesFor($user)->get();
        $today = now()->startOfDay();

        $marked = AttendanceRegister::acrossSchools()
            ->whereIn('school_class_id', $classes->modelKeys())
            ->whereDate('date', $today->toDateString())
            ->pluck('school_class_id')
            ->flip();

        return view('attendance.index', [
            'classes' => $classes,
            'marked' => $marked,
            'todayProblem' => $classes->isNotEmpty() ? $this->days->problem($classes->first(), $today) : null,
        ]);
    }

    public function show(Request $request, SchoolClass $class): View
    {
        Gate::authorize('mark', [AttendanceRegister::class, $class]);

        $date = $this->date($request);
        $register = AttendanceRegister::acrossSchools()->where('school_class_id', $class->id)->whereDate('date', $date->toDateString())->first();
        $marks = $register
            ? AttendanceMark::query()->where('attendance_register_id', $register->id)->pluck('status', 'learner_id')->all()
            : [];

        return view('attendance.show', [
            'class' => $class->loadMissing('stream'),
            'date' => $date,
            'problem' => $this->days->problem($class, $date),
            'learners' => ClassRoll::learners($class),
            'marks' => $marks,
            'register' => $register?->load('markedBy:id,name'),
            'changes' => $register
                ? AttendanceChange::query()->where('attendance_register_id', $register->id)->with(['user:id,name', 'learner'])->latest('id')->limit(20)->get()
                : collect(),
            'statuses' => AttendanceStatus::cases(),
            'previous' => $date->copy()->subWeekday(),
            'next' => $date->copy()->addWeekday(),
        ]);
    }

    public function update(Request $request, SchoolClass $class, SaveRegister $save): FormSaved
    {
        $date = $this->date($request, 'date', required: true);
        $result = $save->handle($this->user($request), $class, $date, (array) $request->input('marks', []));

        return new FormSaved(__('attendance.saved', [
            'class' => $class->loadMissing('stream')->name,
            'present' => $result['counts']['present'],
            'absent' => $result['counts']['absent'],
            'late' => $result['counts']['late'],
            'excused' => $result['counts']['excused'],
        ]), route('attendance.index'));
    }

    public function summary(Request $request, SchoolClass $class): View
    {
        Gate::authorize('mark', [AttendanceRegister::class, $class]);

        $period = in_array($request->query('period'), ['week', 'month', 'term'], true) ? $request->query('period') : 'week';
        $today = now()->startOfDay();
        [$from, $to] = match ($period) {
            'week' => [$today->copy()->startOfWeek(), $today->copy()->endOfWeek()],
            'month' => [$today->copy()->startOfMonth(), $today->copy()->endOfMonth()],
            'term' => $this->days->currentTerm($today) ?? [$today->copy()->startOfYear(), $today->copy()],
        };

        return view('attendance.summary', [
            'class' => $class->loadMissing('stream'),
            'period' => $period,
            'from' => $from,
            'to' => $to->copy()->min($today),
            'totals' => AttendanceTotals::between($class, $from, $to->copy()->min($today)),
        ]);
    }

    public function print(Request $request, SchoolClass $class): View
    {
        Gate::authorize('mark', [AttendanceRegister::class, $class]);

        [$from, $to] = $this->month($request);

        return view('attendance.print', [
            'class' => $class->loadMissing(['stream', 'classTeacher:id,name']),
            'school' => $this->user($request)->school,
            'from' => $from,
            'totals' => AttendanceTotals::between($class, $from, $to),
        ]);
    }

    public function export(Request $request, SchoolClass $class): StreamedResponse
    {
        Gate::authorize('mark', [AttendanceRegister::class, $class]);

        [$from, $to] = $this->month($request);
        $totals = AttendanceTotals::between($class, $from, $to);
        $name = 'register-'.str($class->loadMissing('stream')->name)->slug().'-'.$from->format('Y-m').'.csv';

        return response()->streamDownload(function () use ($totals): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\u{FEFF}"); // Excel reads the names correctly with this mark.
            fputcsv($out, [
                __('learners.admission_number'), __('attendance.print.name'),
                ...array_map(fn (Carbon $day) => $day->format('j'), $totals['days']),
                __('attendance.letter.present'), __('attendance.letter.absent'), __('attendance.letter.late'), __('attendance.letter.excused'),
            ], escape: '');

            foreach ($totals['learners'] as $learner) {
                $counts = $totals['per_learner'][$learner->id];
                fputcsv($out, [
                    $learner->admission_number, $learner->full_name,
                    ...array_map(fn (Carbon $day) => ($totals['marks'][$day->toDateString()][$learner->id] ?? null)?->letter() ?? '', $totals['days']),
                    $counts['present'], $counts['absent'], $counts['late'], $counts['excused'],
                ], escape: '');
            }

            fclose($out);
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * The register day from ?date= (today when missing or unreadable).
     */
    private function date(Request $request, string $key = 'date', bool $required = false): Carbon
    {
        $value = (string) $request->input($key, '');

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) === 1 && ($date = Carbon::createFromFormat('Y-m-d', $value)) !== false && $date->format('Y-m-d') === $value) {
            return $date->startOfDay();
        }

        if ($required) {
            throw ValidationException::withMessages([$key => __('attendance.days.bad_date')]);
        }

        return now()->startOfDay();
    }

    /**
     * The month from ?month=YYYY-MM (this month by default).
     *
     * @return array{0: Carbon, 1: Carbon}
     */
    private function month(Request $request): array
    {
        $value = (string) $request->query('month', '');
        $from = preg_match('/^\d{4}-\d{2}$/', $value) === 1
            ? rescue(fn () => Carbon::createFromFormat('Y-m-d', $value.'-01')->startOfDay(), now()->startOfMonth(), false)
            : now()->startOfMonth();

        return [$from, $from->copy()->endOfMonth()];
    }

    private function user(Request $request): User
    {
        /** @var User $user */
        $user = $request->user();

        return $user;
    }
}
