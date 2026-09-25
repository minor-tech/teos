<?php

// app/Http/Controllers/Admin/CalendarController.php

namespace App\Http\Controllers\Admin;

use App\Actions\Calendar\SaveAcademicYear;
use App\Http\Controllers\Controller;
use App\Http\Responses\FormSaved;
use App\Models\AcademicYear;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The national school calendar: years and their three terms.
 */
class CalendarController extends Controller
{
    public function index(): View
    {
        return view('admin.calendar.index', [
            'years' => AcademicYear::query()->with('terms')->orderByDesc('year')->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.calendar.form', ['year' => null]);
    }

    public function store(Request $request, SaveAcademicYear $save): FormSaved
    {
        $year = $save->handle($this->actor($request), $request->only(['year', 'terms']));

        return new FormSaved(__('calendar.saved', ['year' => $year->year]), route('admin.calendar.index'));
    }

    public function edit(AcademicYear $year): View
    {
        return view('admin.calendar.form', ['year' => $year->load('terms')]);
    }

    public function update(Request $request, AcademicYear $year, SaveAcademicYear $save): FormSaved
    {
        $save->handle($this->actor($request), $request->only(['year', 'terms']), $year);

        return new FormSaved(__('calendar.saved', ['year' => $year->year]), route('admin.calendar.index'));
    }

    private function actor(Request $request): User
    {
        /** @var User $user */
        $user = $request->user();

        return $user;
    }
}
