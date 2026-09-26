<?php

// app/Http/Controllers/MoreController.php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\MoreMenu;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MoreController extends Controller
{
    public function __invoke(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();

        return view('more', ['sections' => MoreMenu::for($user)]);
    }
}
