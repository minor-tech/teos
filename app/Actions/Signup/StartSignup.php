<?php

// app/Actions/Signup/StartSignup.php

namespace App\Actions\Signup;

use App\Models\PendingSignup;
use App\Rules\KenyanPhone;
use App\Rules\NotPhoneNumber;
use App\Support\Audit;
use App\Support\LegalDocuments;
use App\Support\PhoneNumber;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

/**
 * Step 1 of signup: checks name, phone, TSC number and password, creates a pending signup
 * and sends the code. Whether the phone already has an account is only revealed after
 * the code is verified (so numbers can't be tested without owning the phone).
 */
class StartSignup
{
    public function __construct(private SendSignupCode $sendCode) {}

    /**
     * @param  array<string, mixed>  $input
     *
     * @throws ValidationException
     */
    public function handle(array $input, string $ip, ?string $previousSignupId = null): PendingSignup
    {
        $this->ensureIpNotLimited($ip);

        $phone = PhoneNumber::normalise(is_string($input['phone'] ?? null) ? $input['phone'] : null);

        $data = Validator::make([...$input, 'phone' => $phone ?? ($input['phone'] ?? null)], [
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', new KenyanPhone],
            'tsc_number' => ['nullable', 'string', 'regex:/^\d{1,10}$/'],
            'password' => ['required', 'string', Password::defaults(), new NotPhoneNumber($phone)],
            'accept_legal' => ['accepted'],
        ], [
            'tsc_number.regex' => __('signup.tsc_number_format'),
            'accept_legal.accepted' => __('legal.must_accept'),
        ])->validate();

        return DB::transaction(function () use ($data, $previousSignupId): PendingSignup {
            // Starting again replaces any earlier signup in this browser.
            if ($previousSignupId !== null) {
                PendingSignup::query()->whereKey($previousSignupId)->delete();
            }

            $signup = new PendingSignup;
            $signup->forceFill([
                'name' => trim($data['name']),
                'phone' => $data['phone'],
                'tsc_number' => filled($data['tsc_number'] ?? null) ? $data['tsc_number'] : null,
                'password' => $data['password'],
                'terms_version' => LegalDocuments::currentVersions()[LegalDocuments::TERMS],
                'privacy_version' => LegalDocuments::currentVersions()[LegalDocuments::PRIVACY],
                'legal_accepted_at' => now(),
                'expires_at' => now()->addMinutes((int) config('teos.signup.pending_minutes')),
            ])->save();

            Audit::record('signup.started', details: ['phone' => $signup->phone]);

            $this->sendCode->handle($signup, field: 'phone');

            return $signup;
        });
    }

    /**
     * @throws ValidationException
     */
    private function ensureIpNotLimited(string $ip): void
    {
        $key = 'signup:ip:'.sha1($ip);

        if (RateLimiter::tooManyAttempts($key, (int) config('teos.signup.max_per_ip_per_hour'))) {
            throw ValidationException::withMessages([
                'phone' => __('signup.too_many_signups', ['minutes' => (int) ceil(RateLimiter::availableIn($key) / 60)]),
            ]);
        }

        RateLimiter::hit($key, 3600);
    }
}
