<?php

// app/Http/Controllers/Auth/PasswordResetController.php

namespace App\Http\Controllers\Auth;

use App\Actions\Auth\ResetPassword;
use App\Actions\Auth\StartPasswordReset;
use App\Actions\Auth\VerifyResetCode;
use App\Http\Controllers\Controller;
use App\Http\Responses\FormSaved;
use App\Models\PasswordResetCode;
use App\Services\Sms\OneTimeCode;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * "Forgot password" by SMS code. The reset's id lives only in the session.
 */
class PasswordResetController extends Controller
{
    public const SESSION_KEY = 'password_reset.id';

    public function create(): View
    {
        return view('auth.forgot.phone');
    }

    public function store(Request $request, StartPasswordReset $startReset): FormSaved
    {
        $reset = $startReset->handle(
            $request->string('phone')->toString(),
            (string) $request->ip(),
            $request->session()->get(self::SESSION_KEY),
        );

        $request->session()->put(self::SESSION_KEY, $reset->id);

        // The same answer whether or not the number has an account.
        return new FormSaved(__('auth.reset.code_sent_if_account'), route('password.forgot.verify'), 'info');
    }

    public function showVerify(Request $request): View|RedirectResponse
    {
        $reset = $this->currentReset($request);

        if ($reset === null) {
            return redirect()->route('password.forgot')->with('warning', __('auth.reset.expired'));
        }

        if ($reset->isVerified()) {
            return redirect()->route('password.forgot.new');
        }

        return view('auth.forgot.code', ['reset' => $reset]);
    }

    public function verify(Request $request, VerifyResetCode $verifyCode): FormSaved
    {
        $request->validate(['code' => ['required', 'string', 'max:10']]);

        $reset = $this->currentReset($request);

        if ($reset === null) {
            return new FormSaved(__('auth.reset.expired'), route('password.forgot'), 'warning');
        }

        $verifyCode->handle($reset, $request->string('code')->toString());

        return new FormSaved(__('auth.reset.verified'), route('password.forgot.new'));
    }

    public function resend(Request $request, OneTimeCode $oneTimeCode): FormSaved
    {
        $reset = $this->currentReset($request);

        if ($reset === null) {
            return new FormSaved(__('auth.reset.expired'), route('password.forgot'), 'warning');
        }

        if (! $reset->isVerified()) {
            $oneTimeCode->send($reset, 'auth.reset.sms_message', isResend: true, deliver: $reset->user_id !== null);
        }

        return new FormSaved(__('auth.reset.code_sent_if_account'), route('password.forgot.verify'), 'info');
    }

    public function showNew(Request $request): View|RedirectResponse
    {
        $reset = $this->currentReset($request);

        if ($reset === null || ! $reset->isVerified()) {
            return redirect()->route('password.forgot')->with('warning', __('auth.reset.expired'));
        }

        return view('auth.forgot.new-password');
    }

    public function update(Request $request, ResetPassword $resetPassword): FormSaved
    {
        $reset = $this->currentReset($request);

        if ($reset === null || ! $reset->isVerified()) {
            return new FormSaved(__('auth.reset.expired'), route('password.forgot'), 'warning');
        }

        $user = $resetPassword->handle($reset, $request->string('password')->toString());

        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->forget(self::SESSION_KEY);

        return new FormSaved(__('auth.reset.done'), route('home'));
    }

    /**
     * The reset for this browser, or null if there is none or it has expired.
     */
    private function currentReset(Request $request): ?PasswordResetCode
    {
        $id = $request->session()->get(self::SESSION_KEY);
        $reset = is_string($id) ? PasswordResetCode::query()->find($id) : null;

        if ($reset === null || $reset->isExpired()) {
            $request->session()->forget(self::SESSION_KEY);

            return null;
        }

        return $reset;
    }
}
