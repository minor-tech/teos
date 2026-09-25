<?php

// app/Http/Controllers/HomeController.php

namespace App\Http\Controllers;

use App\Actions\Schools\CountColleagues;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(Request $request, CountColleagues $countColleagues): View
    {
        /** @var User $user */
        $user = $request->user();
        $school = $user->school;

        return view('home', [
            'school' => $school,
            'colleagues' => $school ? $countColleagues->handle($school, except: $user) : 0,
        ]);
    }
}
