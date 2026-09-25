<?php

// app/Http/Controllers/Admin/SchoolController.php

namespace App\Http\Controllers\Admin;

use App\Actions\Admin\AdminSchoolList;
use App\Actions\Admin\SchoolDetail;
use App\Enums\SchoolPlan;
use App\Enums\SchoolStatus;
use App\Http\Controllers\Controller;
use App\Models\School;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SchoolController extends Controller
{
    public function index(Request $request, AdminSchoolList $list): View
    {
        return view('admin.schools.index', [
            'schools' => $list->handle(
                $request->string('q')->toString(),
                $request->string('county')->toString(),
                $request->string('status')->toString(),
                $request->boolean('personal'),
            ),
            'counties' => config('teos.counties'),
            'statuses' => collect(SchoolStatus::cases())->mapWithKeys(fn (SchoolStatus $status) => [$status->value => $status->label()])->all(),
            'filters' => $request->only(['q', 'county', 'status', 'personal']),
        ]);
    }

    public function show(School $school, SchoolDetail $detail): View
    {
        return view('admin.schools.show', [
            'school' => $school,
            ...$detail->handle($school),
            'plans' => collect(SchoolPlan::cases())->mapWithKeys(fn (SchoolPlan $plan) => [$plan->value => $plan->label()])->all(),
        ]);
    }
}
