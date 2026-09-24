<?php

// app/Actions/Auth/AttemptLogin.php

namespace App\Actions\Auth;

use App\Enums\SchoolStatus;
use App\Events\LoginFailed;
use App\Models\User;
use App\Support\PhoneNumber;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/**
 * Checks a phone-or-email and password and returns the user who may sign in.
 * Does not start a session, so a future API (Phase 5) can reuse it.
 *
 * Rate limits (failed tries only):
 *  - 5 per minute for the same phone/email from the same IP
 *  - 20 per minute from one IP, whatever accounts are tried
 */
class AttemptLogin
{
    public const MAX_PER_ACCOUNT = 5;

    public const MAX_PER_IP = 20;

    public const DECAY_SECONDS = 60;

    /**
     * @throws ValidationException
     */
    public function handle(string $login, string $password, string $ip): User
    {
        $identifier = $this->identifier($login);
        $accountKey = 'login:account:'.sha1($identifier.'|'.$ip);
        $ipKey = 'login:ip:'.sha1($ip);

        $this->ensureNotRateLimited($accountKey, $ipKey);

        $user = $this->findUser($identifier);

        if ($user === null || ! Hash::check($password, $user->password)) {
            RateLimiter::hit($accountKey, self::DECAY_SECONDS);
            RateLimiter::hit($ipKey, self::DECAY_SECONDS);

            LoginFailed::dispatch($user, $identifier, LoginFailed::WRONG_DETAILS);

            throw ValidationException::withMessages(['login' => __('auth.failed')]);
        }

        if (! $user->is_active) {
            LoginFailed::dispatch($user, $identifier, LoginFailed::DEACTIVATED);

            throw ValidationException::withMessages(['login' => __('auth.deactivated')]);
        }

        if (! $user->hasValidSchool()) {
            LoginFailed::dispatch($user, $identifier, LoginFailed::NOT_SET_UP);

            throw ValidationException::withMessages(['login' => __('auth.not_set_up')]);
        }

        if ($user->school?->status === SchoolStatus::Suspended) {
            LoginFailed::dispatch($user, $identifier, LoginFailed::SCHOOL_SUSPENDED);

            throw ValidationException::withMessages(['login' => __('auth.school_suspended')]);
        }

        RateLimiter::clear($accountKey);

        return $user;
    }

    /**
     * Phones are compared in stored form, emails in lowercase.
     */
    private function identifier(string $login): string
    {
        $login = trim($login);

        if (str_contains($login, '@')) {
            return mb_strtolower($login);
        }

        return PhoneNumber::normalise($login) ?? mb_strtolower($login);
    }

    private function findUser(string $identifier): ?User
    {
        $column = str_contains($identifier, '@') ? 'email' : 'phone';

        if ($column === 'phone' && ! str_starts_with($identifier, '+254')) {
            return null;
        }

        return User::query()->where($column, $identifier)->first();
    }

    /**
     * @throws ValidationException
     */
    private function ensureNotRateLimited(string $accountKey, string $ipKey): void
    {
        foreach ([$accountKey => self::MAX_PER_ACCOUNT, $ipKey => self::MAX_PER_IP] as $key => $max) {
            if (RateLimiter::tooManyAttempts($key, $max)) {
                throw ValidationException::withMessages([
                    'login' => __('auth.throttle', ['seconds' => RateLimiter::availableIn($key)]),
                ]);
            }
        }
    }
}
