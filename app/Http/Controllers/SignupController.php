<?php

// app/Http/Controllers/SignupController.php

namespace App\Http\Controllers;

use App\Actions\Signup\SendSignupCode;
use App\Actions\Signup\StartSignup;
use App\Actions\Signup\VerifySignupCode;
use App\Http\Responses\FormSaved;
use App\Models\PendingSignup;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Teacher signup. The pending signup's id lives only in the session, never in the URL.
 */
class SignupController extends Controller
{
    public const SESSION_KEY = 'signup.pending_id';

    public function create(): View
    {
        return view('signup.start');
    }

    public function store(Request $request, StartSignup $startSignup): FormSaved
    {
        $signup = $startSignup->handle(
            $request->only(['name', 'phone', 'tsc_number', 'password']),
            (string) $request->ip(),
            $request->session()->get(self::SESSION_KEY),
        );

        $request->session()->put(self::SESSION_KEY, $signup->id);

        return new FormSaved(__('signup.code_sent', ['phone' => $signup->phone_display]), route('signup.verify'));
    }

    public function showVerify(Request $request): View|RedirectResponse
    {
        $signup = $this->pendingSignup($request);

        if ($signup === null) {
            return redirect()->route('signup')->with('warning', __('signup.expired'));
        }

        return view('signup.verify', ['signup' => $signup]);
    }

    public function verify(Request $request, VerifySignupCode $verifyCode): FormSaved
    {
        $request->validate(['code' => ['required', 'string', 'max:10']]);

        $signup = $this->pendingSignup($request);

        if ($signup === null) {
            return new FormSaved(__('signup.expired'), route('signup'), 'warning');
        }

        if ($verifyCode->handle($signup, $request->string('code')->toString()) === VerifySignupCode::PHONE_TAKEN) {
            $request->session()->forget(self::SESSION_KEY);

            return new FormSaved(__('signup.phone_taken'), route('login'), 'info');
        }

        return new FormSaved(__('signup.verified'), route('signup.verify'));
    }

    public function resend(Request $request, SendSignupCode $sendCode): FormSaved
    {
        $signup = $this->pendingSignup($request);

        if ($signup === null) {
            return new FormSaved(__('signup.expired'), route('signup'), 'warning');
        }

        if (! $signup->isVerified()) {
            $sendCode->handle($signup, isResend: true);
        }

        return new FormSaved(__('signup.code_sent', ['phone' => $signup->phone_display]), route('signup.verify'));
    }

    /**
     * The pending signup for this browser, or null if there is none or it has expired.
     */
    private function pendingSignup(Request $request): ?PendingSignup
    {
        $id = $request->session()->get(self::SESSION_KEY);
        $signup = is_string($id) ? PendingSignup::query()->find($id) : null;

        if ($signup === null || $signup->isExpired()) {
            $request->session()->forget(self::SESSION_KEY);

            return null;
        }

        return $signup;
    }
}
