<?php

// app/Http/Controllers/GradesController.php

namespace App\Http\Controllers;

use App\Actions\Schools\SaveGrades;
use App\Actions\Timetable\SaveSchoolDay;
use App\Enums\GradeBand;
use App\Http\Responses\FormSaved;
use App\Models\User;
use App\Support\SchoolGrades;
use App\Support\TeacherGrades;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The grades a school uses (PP1 to Grade 9) and the grades a teacher teaches.
 */
class GradesController extends Controller
{
    public function edit(Request $request): View
    {
        $user = $this->user($request);

        return view('grades.edit', [
            'bands' => GradeBand::cases(),
            'schoolGrades' => SchoolGrades::for($user->school),
            'myGrades' => TeacherGrades::for($user),
            'chosen' => (array) $user->grades,
            'canEdit' => SaveSchoolDay::allowed($user),
        ]);
    }

    public function update(Request $request, SaveGrades $save): FormSaved
    {
        $save->school($this->user($request), $request->only('grades'));

        return new FormSaved(__('grades.saved'), route('grades.edit'));
    }

    public function updateMine(Request $request, SaveGrades $save): FormSaved
    {
        $save->mine($this->user($request), $request->only('grades'));

        return new FormSaved(__('grades.mine_saved'), route('grades.edit'));
    }

    private function user(Request $request): User
    {
        /** @var User $user */
        $user = $request->user();

        return $user;
    }
}
