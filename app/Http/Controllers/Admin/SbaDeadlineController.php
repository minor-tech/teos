<?php

// app/Http/Controllers/Admin/SbaDeadlineController.php

namespace App\Http\Controllers\Admin;

use App\Actions\Assessment\ManageSbaDeadlines;
use App\Enums\Grade;
use App\Http\Controllers\Controller;
use App\Http\Responses\FormSaved;
use App\Models\SbaDeadline;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The super admin's list of KNEC SBA deadlines, published to every school's teachers.
 */
class SbaDeadlineController extends Controller
{
    public function index(): View
    {
        return view('admin.sba-deadlines.index', [
            'deadlines' => SbaDeadline::query()->orderByDesc('due_on')->paginate((int) config('teos.pagination.per_page')),
        ]);
    }

    public function create(): View
    {
        return view('admin.sba-deadlines.form', ['deadline' => null, 'grades' => Grade::options()]);
    }

    public function store(Request $request, ManageSbaDeadlines $manage): FormSaved
    {
        $manage->save($this->user($request), $request->only(['title', 'grade', 'learning_area', 'due_on', 'required_assessments', 'notes']));

        return new FormSaved(__('sba.admin.saved'), route('admin.sba-deadlines.index'));
    }

    public function edit(SbaDeadline $deadline): View
    {
        return view('admin.sba-deadlines.form', ['deadline' => $deadline, 'grades' => Grade::options()]);
    }

    public function update(Request $request, SbaDeadline $deadline, ManageSbaDeadlines $manage): FormSaved
    {
        $manage->save($this->user($request), $request->only(['title', 'grade', 'learning_area', 'due_on', 'required_assessments', 'notes']), $deadline);

        return new FormSaved(__('sba.admin.saved'), route('admin.sba-deadlines.index'));
    }

    public function destroy(Request $request, SbaDeadline $deadline, ManageSbaDeadlines $manage): FormSaved
    {
        $manage->delete($this->user($request), $deadline);

        return new FormSaved(__('sba.admin.deleted'), route('admin.sba-deadlines.index'));
    }

    private function user(Request $request): User
    {
        /** @var User $user */
        $user = $request->user();

        return $user;
    }
}
