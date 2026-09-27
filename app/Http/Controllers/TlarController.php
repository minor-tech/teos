<?php

// app/Http/Controllers/TlarController.php

namespace App\Http\Controllers;

use App\Actions\Forms\SaveTlarWeek;
use App\Actions\Timetable\SaveSchoolDay;
use App\Http\Responses\FormSaved;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\User;
use App\Support\Forms\FormAccess;
use App\Support\Forms\FormCatalog;
use App\Support\Forms\FormRender;
use App\Support\Forms\TlarWeek;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Throwable;

/**
 * The TSC Teacher Lesson Attendance Register: a class's week from the timetable, the class-secretary columns
 * when the school keeps them in TEOS, the deputy head's totals, and the A4 print.
 */
class TlarController extends Controller
{
    public function index(Request $request): View
    {
        [$classes, $class, $day] = $this->context($request);

        return view('forms.tlar', [
            'classes' => $classes,
            'week' => $class ? TlarWeek::for($class, $day) : null,
            'school' => $this->user($request)->school,
            'canSwitch' => SaveSchoolDay::allowed($this->user($request)),
            'templateLabel' => FormRender::templateLabel(FormCatalog::TLAR),
        ]);
    }

    public function print(Request $request): View|RedirectResponse
    {
        [, $class, $day] = $this->context($request);
        if ($class === null) {
            return redirect()->route('forms.tlar');
        }

        return view('forms.tlar-print', [
            'week' => TlarWeek::for($class, $day),
            'school' => School::query()->find($class->school_id),
            'entries' => (bool) School::query()->find($class->school_id)?->tlar_entries_enabled,
        ]);
    }

    public function save(Request $request, SchoolClass $class, SaveTlarWeek $save): FormSaved
    {
        $save->save($this->user($request), $class->load('school'), $request->only('entries'));

        return new FormSaved(__('tlar.saved'), route('forms.tlar', ['class' => $class->id, 'week' => $request->input('week')]));
    }

    public function settings(Request $request, SaveTlarWeek $save): FormSaved
    {
        $save->enable($this->user($request), $request->boolean('enabled'));

        return new FormSaved(__('tlar.settings_saved'), route('forms.tlar'));
    }

    /**
     * The classes the user keeps the register for, the chosen one, and a day in the chosen week (default this week).
     *
     * @return array{0: Collection<int, SchoolClass>, 1: SchoolClass|null, 2: Carbon}
     */
    private function context(Request $request): array
    {
        $user = $this->user($request);
        abort_unless(FormAccess::canUse($user), 403);

        $classes = SchoolClass::query()->with('stream')->where('year', now()->year)->get()
            ->filter(fn (SchoolClass $class) => FormAccess::canPrepare($user, $class))
            ->sortBy(fn (SchoolClass $class) => sprintf('%03d-%s', $class->grade->value + 10, $class->name))
            ->values();

        try {
            $day = $request->filled('week') ? Carbon::createFromFormat('Y-m-d', (string) $request->query('week'))->startOfDay() : now()->startOfDay();
        } catch (Throwable) {
            $day = now()->startOfDay();
        }

        return [$classes, $classes->firstWhere('id', $request->integer('class')) ?? $classes->first(), $day];
    }

    private function user(Request $request): User
    {
        /** @var User $user */
        $user = $request->user();

        return $user;
    }
}
