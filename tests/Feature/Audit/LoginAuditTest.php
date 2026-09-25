<?php

// tests/Feature/Audit/LoginAuditTest.php

namespace Tests\Feature\Audit;

use App\Actions\Auth\AttemptLogin;
use App\Events\LoginFailed;
use App\Models\AuditLog;
use App\Models\School;
use App\Models\User;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class LoginAuditTest extends TestCase
{
    private const PASSWORD = 'secret-pass-1';

    private function user(array $attributes = []): User
    {
        return User::factory()->create(['phone' => '0712345678', 'password' => self::PASSWORD, ...$attributes]);
    }

    public function test_a_successful_sign_in_is_recorded(): void
    {
        $user = $this->user();

        $this->withServerVariables(['REMOTE_ADDR' => '41.90.1.2'])
            ->post('/login', ['login' => '0712345678', 'password' => self::PASSWORD]);

        $log = AuditLog::query()->where('action', 'user.login')->sole();
        $this->assertSame($user->id, $log->actor_id);
        $this->assertSame($user->getMorphClass(), $log->subject_type);
        $this->assertSame($user->id, $log->subject_id);
        $this->assertSame($user->school_id, $log->school_id);
        $this->assertSame('41.90.1.2', $log->ip_address);
        $this->assertNull($log->details);
        $this->assertNotNull($log->created_at);
    }

    /**
     * @return array<string, array{array<string, mixed>, string, string}>
     */
    public static function failures(): array
    {
        return [
            'wrong password' => [[], 'wrong-password', LoginFailed::WRONG_DETAILS],
            'deactivated' => [['is_active' => false], self::PASSWORD, LoginFailed::DEACTIVATED],
            'not set up' => [['school_id' => null], self::PASSWORD, LoginFailed::NOT_SET_UP],
        ];
    }

    #[DataProvider('failures')]
    public function test_a_refused_sign_in_is_recorded_with_the_reason(array $attributes, string $password, string $reason): void
    {
        $user = $this->user($attributes);

        $this->post('/login', ['login' => '0712 345 678', 'password' => $password]);

        $log = AuditLog::query()->where('action', 'user.login_failed')->sole();
        $this->assertNull($log->actor_id);
        $this->assertSame($user->id, $log->subject_id);
        $this->assertSame(['login' => '+254712345678', 'reason' => $reason], $log->details);
    }

    public function test_a_suspended_school_sign_in_is_recorded_with_the_reason(): void
    {
        $this->user(['school_id' => School::factory()->suspended()]);

        $this->post('/login', ['login' => '0712345678', 'password' => self::PASSWORD]);

        $this->assertSame(LoginFailed::SCHOOL_SUSPENDED, AuditLog::query()->where('action', 'user.login_failed')->sole()->details['reason']);
    }

    public function test_a_sign_in_for_an_unknown_account_records_what_was_typed(): void
    {
        $this->post('/login', ['login' => 'Nobody@Example.com', 'password' => 'whatever']);

        $log = AuditLog::query()->where('action', 'user.login_failed')->sole();
        $this->assertNull($log->subject_id);
        $this->assertNull($log->school_id);
        $this->assertSame(['login' => 'nobody@example.com', 'reason' => LoginFailed::WRONG_DETAILS], $log->details);
    }

    public function test_tries_blocked_by_the_rate_limit_are_not_recorded(): void
    {
        $this->user();

        for ($i = 0; $i < AttemptLogin::MAX_PER_ACCOUNT + 3; $i++) {
            $this->post('/login', ['login' => '0712345678', 'password' => 'wrong-password']);
        }

        $this->assertSame(AttemptLogin::MAX_PER_ACCOUNT, AuditLog::query()->where('action', 'user.login_failed')->count());
    }

    public function test_an_automatic_keep_me_signed_in_sign_in_is_recorded_as_remembered(): void
    {
        $user = $this->user();
        $user->forceFill(['remember_token' => 'remember-token-123'])->save();
        $recaller = auth()->guard('web')->getRecallerName();

        $this->withCookie($recaller, $user->id.'|remember-token-123|'.$user->password)->get('/')->assertOk();

        $log = AuditLog::query()->where('action', 'user.login')->sole();
        $this->assertSame(['remembered' => true], $log->details);
        $this->assertSame($user->id, $log->actor_id);
    }

    public function test_a_sign_in_that_is_not_from_the_remember_cookie_is_not_marked_remembered(): void
    {
        $this->syncPermissions();
        $sms = $this->fakeSms();
        $school = School::factory()->create();

        $this->postJson('/signup', ['name' => 'Amina', 'phone' => '0799000000', 'password' => 'secret-pass-1', 'accept_legal' => '1']);
        $this->postJson('/signup/verify', ['code' => $sms->lastCode()]);
        $this->postJson('/signup/school/join', ['school_id' => $school->id])->assertOk();

        $this->assertNull(AuditLog::query()->where('action', 'user.login')->sole()->details);
    }

    public function test_signing_out_is_recorded(): void
    {
        $user = $this->signIn();

        $this->post('/logout');

        $log = AuditLog::query()->where('action', 'user.logout')->sole();
        $this->assertSame($user->id, $log->actor_id);
    }

    public function test_the_password_is_never_stored_in_the_log(): void
    {
        $this->user();

        $this->post('/login', ['login' => '0712345678', 'password' => 'wrong-password']);
        $this->post('/login', ['login' => '0712345678', 'password' => self::PASSWORD]);

        $everything = AuditLog::query()->get()->toJson();
        $this->assertStringNotContainsString('wrong-password', $everything);
        $this->assertStringNotContainsString(self::PASSWORD, $everything);
    }
}
