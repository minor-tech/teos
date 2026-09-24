<?php

// app/Http/Controllers/Auth/PasswordChangeController.php

namespace App\Http\Controllers\Auth;

use App\Actions\Auth\ChangePassword;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ChangePasswordRequest;
use App\Http\Responses\FormSaved;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PasswordChangeController extends Controller
{
    public function edit(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();

        return view('auth.change-password', ['mustChange' => $user->must_change_password]);
    }

    public function update(ChangePasswordRequest $request, ChangePassword $changePassword): FormSaved
    {
        /** @var User $user */
        $user = $request->user();

        $changePassword->handle($user, $request->string('password')->toString());

        return new FormSaved(__('auth.password_changed'), route('home'));
    }
}
