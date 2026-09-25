<?php

// app/Http/Controllers/Admin/SchoolMergeController.php

namespace App\Http\Controllers\Admin;

use App\Actions\Admin\MergeSchools;
use App\Actions\Admin\PreviewSchoolMerge;
use App\Http\Controllers\Controller;
use App\Http\Responses\FormSaved;
use App\Models\School;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Merging a duplicate school ({school}) into the school to keep ({into}).
 */
class SchoolMergeController extends Controller
{
    public function preview(School $school, School $into, PreviewSchoolMerge $preview): View
    {
        return view('admin.schools.merge', [
            'from' => $school,
            'into' => $into,
            'preview' => $preview->handle($school, $into),
        ]);
    }

    public function merge(Request $request, School $school, School $into, MergeSchools $merge): FormSaved
    {
        $request->validate(['reason' => ['required', 'string', 'max:500']], ['reason.required' => __('admin.merge.reason_required')]);

        /** @var User $actor */
        $actor = $request->user();

        $merge->handle($actor, $school, $into, $request->string('reason')->toString());

        return new FormSaved(__('admin.merge.done', ['from' => $school->name, 'into' => $into->name]), route('admin.schools.show', $into));
    }
}
