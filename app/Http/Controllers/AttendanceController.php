<?php

// app/Http/Controllers/AttendanceController.php

namespace App\Http\Controllers;

use App\Actions\Attendance\SaveRegister;
use App\Enums\AttendanceStatus;
use App\Http\Responses\FormSaved;
use App\Models\AttendanceBook;
use App\Models\AttendanceChange;
use App\Models\AttendanceMark;
use App\Models\AttendanceRegister;
use App\Models\SchoolClass;
use App\Models\User;
use App\Support\Attendance\AttendanceTotals;
use App\Support\Attendance\Register;
use App\Support\Attendance\RegisterDays;
use App\Support\Attendance\RegisterGrid;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Registers like the paper book: the teacher's registers (one per class and learning area, plus the Class
 * register for a class teacher) with today's state; a register's page (mark today by listing only who is
 * absent, then the four-week grid); corrections cell by cell; totals; and the register to print or export.
 * A register is chosen with ?area= (a learning area id; missing = the Class register).
 */
class AttendanceController extends Controller
{
    public function __construct(private RegisterDays $days, private RegisterGrid $grid) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', AttendanceRegister::class);

        $user = $this->user($request);
        $registers = Register::keptBy($user);
        $keys = $registers->map(fn (Register $register) => $register->class->id.'-'.($register->area?->id ?? 0))->all();
        $others = Register::schoolClassRegisters($user)
            ->reject(fn (Register $register) => in_array($register->class->id.'-0', $keys, true))
            ->values();
        $today = now()->startOfDay();

        return view('attendance.index', [
            'registers' => $registers,
            'others' => $others,
            'marked' => $this->markedOn($registers->concat($others), $today),
            'todayProblem' => $registers->isNotEmpty() ? $this->days->problem($registers->first()->class, $today) : null,
        ]);
    }

    public function show(Request $request, SchoolClass $class): View
    {
        $user = $this->user($request);
        $register = Register::resolve($user, $class->loadMissing('stream'), $request->query('area'));
        $today = now()->startOfDay();

        // The day being marked: today, or a past school day that was never marked (?date=).
        $date = $this->date($request) ?? $today;
        $grid = $this->grid->build($register, $request->integer('block') ?: null, $today);
        $book = $register->book();
        $day = $book ? AttendanceRegister::acrossSchools()->where('attendance_book_id', $book->id)->whereDate('date', $date->toDateString())->first() : null;
        $learners = $grid['learners'];

        return view('attendance.show', [
            'register' => $register,
            'keeper' => $register->keeper(),
            'school' => $user->school,
            'grid' => $grid,
            'date' => $date,
            'isToday' => $date->isSameDay($today),
            'problem' => $this->days->problem($class, $date, $today),
            'learners' => $learners,
            'day' => $day?->load('markedBy:id,name'),
            // Today's absent / late / excused learners when the day is already saved (to change them).
            'exceptions' => $day
                ? AttendanceMark::query()->where('attendance_register_id', $day->id)->where('status', '!=', AttendanceStatus::Present->value)->pluck('status', 'learner_id')->map(fn (AttendanceStatus $status) => $status->value)->all()
                : [],
            'changes' => $book
                ? AttendanceChange::query()->whereIn('attendance_register_id', AttendanceRegister::acrossSchools()->where('attendance_book_id', $book->id)->select('id'))->with(['user:id,name', 'learner'])->latest('id')->limit(10)->get()
                : collect(),
            'statuses' => AttendanceStatus::cases(),
        ]);
    }

    public function update(Request $request, SchoolClass $class, SaveRegister $save): FormSaved
    {
        $user = $this->user($request);
        $register = Register::resolve($user, $class->loadMissing('stream'), $request->input('area'));
        $date = $this->date($request) ?? throw ValidationException::withMessages(['date' => __('attendance.days.bad_date')]);
        $back = route('attendance.show', $register->params(['block' => $request->integer('block') ?: null]));

        // One cell of the grid, on a day that is already marked.
        if ($request->filled('learner')) {
            $result = $save->correct($user, $register, $date, $request->integer('learner'), $request->input('status'));

            return new FormSaved(__('attendance.corrected', ['date' => $date->translatedFormat('D j M')]), $back);
        }

        $result = $save->handle($user, $register, $date, (array) $request->input('marks', []));

        return new FormSaved(__('attendance.saved', [
            'register' => $register->title(),
            'present' => $result['counts']['present'],
            'absent' => $result['counts']['absent'],
            'late' => $result['counts']['late'],
            'excused' => $result['counts']['excused'],
        ]), $back);
    }

    public function summary(Request $request, SchoolClass $class): View
    {
        $register = Register::resolve($this->user($request), $class->loadMissing('stream'), $request->query('area'));

        $period = in_array($request->query('period'), ['week', 'month', 'term'], true) ? $request->query('period') : 'week';
        $today = now()->startOfDay();
        [$from, $to] = match ($period) {
            'week' => [$today->copy()->startOfWeek(), $today->copy()->endOfWeek()],
            'month' => [$today->copy()->startOfMonth(), $today->copy()->endOfMonth()],
            'term' => $this->days->currentTerm($today) ?? [$today->copy()->startOfYear(), $today->copy()],
        };

        return view('attendance.summary', [
            'register' => $register,
            'class' => $class,
            'period' => $period,
            'from' => $from,
            'to' => $to->copy()->min($today),
            'totals' => AttendanceTotals::between($register, $from, $to->copy()->min($today)),
        ]);
    }

    /**
     * The register to print or save as PDF: A4 landscape, the same four-week block as on screen.
     */
    public function print(Request $request, SchoolClass $class): View
    {
        $user = $this->user($request);
        $register = Register::resolve($user, $class->loadMissing('stream'), $request->query('area'));

        return view('attendance.print', [
            'register' => $register,
            'keeper' => $register->keeper(),
            'school' => $user->school,
            'grid' => $this->grid->build($register, $request->integer('block') ?: null),
        ]);
    }

    /**
     * The same four-week block as a spreadsheet (CSV).
     */
    public function export(Request $request, SchoolClass $class): StreamedResponse
    {
        $register = Register::resolve($this->user($request), $class->loadMissing('stream'), $request->query('area'));
        $grid = $this->grid->build($register, $request->integer('block') ?: null);
        $name = 'register-'.str($register->title())->slug().'-weeks-'.(($grid['block'] - 1) * RegisterGrid::WEEKS + 1).'.csv';

        return response()->streamDownload(function () use ($grid): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\u{FEFF}"); // Excel reads the names correctly with this mark.

            $head = [__('attendance.print.sn'), __('learners.admission_number'), __('attendance.print.name')];
            foreach ($grid['weeks'] as $week) {
                foreach ($week['days'] as $day) {
                    $head[] = __('attendance.print.week', ['number' => $week['number']]).' '.$day['date']->translatedFormat('D j M');
                }
                $head[] = __('attendance.print.week', ['number' => $week['number']]).' '.__('attendance.print.total');
            }
            fputcsv($out, $head, escape: '');

            foreach ($grid['learners'] as $index => $learner) {
                $row = [$index + 1, $learner->admission_number, $learner->full_name];
                foreach ($grid['weeks'] as $week) {
                    foreach ($week['days'] as $day) {
                        $row[] = ($grid['marks'][$day['date']->toDateString()][$learner->id] ?? null)?->symbol() ?? '';
                    }
                    $row[] = $grid['week_totals'][$learner->id][$week['number']] ?? '';
                }
                fputcsv($out, $row, escape: '');
            }

            fclose($out);
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Which of these registers have today marked: "classId-areaId" => true.
     *
     * @param  Collection<int, Register>  $registers
     * @return array<string, true>
     */
    private function markedOn(Collection $registers, Carbon $day): array
    {
        $classIds = $registers->map(fn (Register $register) => $register->class->id)->unique()->all();

        if ($classIds === []) {
            return [];
        }

        $bookIds = AttendanceRegister::acrossSchools()
            ->whereIn('school_class_id', $classIds)
            ->whereDate('date', $day->toDateString())
            ->pluck('attendance_book_id');

        return AttendanceBook::acrossSchools()
            ->whereIn('id', $bookIds)
            ->get(['school_class_id', 'learning_area_id'])
            ->mapWithKeys(fn (AttendanceBook $book) => [$book->school_class_id.'-'.($book->learning_area_id ?? 0) => true])
            ->all();
    }

    /**
     * The day from ?date= / date (null when missing; a bad value is refused).
     */
    private function date(Request $request): ?Carbon
    {
        $value = (string) $request->input('date', '');

        if ($value === '') {
            return null;
        }

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) === 1 && ($date = Carbon::createFromFormat('Y-m-d', $value)) !== false && $date->format('Y-m-d') === $value) {
            return $date->startOfDay();
        }

        throw ValidationException::withMessages(['date' => __('attendance.days.bad_date')]);
    }

    private function user(Request $request): User
    {
        /** @var User $user */
        $user = $request->user();

        return $user;
    }
}
