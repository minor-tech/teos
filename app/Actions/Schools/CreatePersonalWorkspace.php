<?php

// app/Actions/Schools/CreatePersonalWorkspace.php

namespace App\Actions\Schools;

use App\Models\School;
use Illuminate\Support\Str;

/**
 * A private "school" for one teacher working on their own ("Amina's classes").
 * Never searchable, never claimable, no colleagues. Later merged into the teacher's real school.
 */
class CreatePersonalWorkspace
{
    public function handle(string $teacherName, string $county): School
    {
        $school = new School([
            'name' => __('schools.workspace.name', ['name' => Str::of($teacherName)->trim()->before(' ')->toString()]),
            'county' => $county,
        ]);
        $school->forceFill(['is_personal' => true])->save();

        return $school;
    }
}
