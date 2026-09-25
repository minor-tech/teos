<?php

// tests/Feature/Auth/PasswordResetTest.php

namespace Tests\Feature\Auth;

use App\Actions\Auth\StartPasswordReset;
use App\Enums\Role;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Models\AuditLog;
use App\Models\PasswordResetCode;
use App\Models\School;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Fakes\FakeSmsSender;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    private FakeSmsSender $sms;

    protected function setUp(): void
    {
        parent::setUp();

        $this->sms = $this->fakeSms();
    }

    private function teacher(array $attributes = []): User
    {
        return $this->userWithRole(Role::Teacher, ['phone' => '0712345678', 'password' => 'old-pass-123', ...$attributes]);
    }

    private function wrongCode(): string
    {
        return $this->sms->lastCode() === '000000' ? '111111' : '000000';
    }

    // --- Happy path ------------------------------------------------------------

    public function test_the_login_page_links_to_forgot_password(): void
    {
        $this->get('/login')->assertSee(route('password.forgot'));
        $this->get('/password/forgot')->assertOk()->assertSee(__('auth.reset.title'));
    }

    public function test_a_teacher_resets_their_password_and_is_signed_in(): void
    {
        $user = $this->teacher(['must_change_password' => true]);
        $oldRememberToken = $user->getRememberToken();

        $this->postJson('/password/forgot', ['phone' => '0712 345 678'])
            ->assertOk()
            ->assertJson(['message' => __('auth.reset.code_sent_if_account'), 'redirect' => route('password.forgot.verify')]);
        $this->assertCount(1, $this->sms->sent);
        $this->assertStringContainsString('password reset code', $this->sms->sent[0]['message']);

        $this->postJson('/password/forgot/verify', ['code' => $this->sms->lastCode()])
            ->assertJson(['redirect' => route('password.forgot.new')]);
        $this->get('/password/forgot/new')->assertOk()->assertSee('data-teos-reveal', false);

        $this->postJson('/password/forgot/new', ['password' => 'new-pass-456'])
            ->assertOk()
            ->assertJson(['redirect' => route('home')]);

        $user->refresh();
        $this->assertAuthenticatedAs($user);
        $this->assertTrue(Hash::check('new-pass-456', $user->password));
        $this->assertFalse($user->must_change_password);
        $this->assertNotSame($oldRememberToken, $user->getRememberToken());
        $this->assertSame(0, PasswordResetCode::query()->count());
        $this->assertNull(session(PasswordResetController::SESSION_KEY));
        $this->assertSame(1, AuditLog::query()->where('action', 'user.password_reset')->where('actor_id', $user->id)->count());
    }

    public function test_other_devices_are_signed_out_after_a_reset(): void
    {
        $user = $this->teacher();
        $oldHash = $user->password;

        $this->postJson('/password/forgot', ['phone' => '0712345678']);
        $this->postJson('/password/forgot/verify', ['code' => $this->sms->lastCode()]);
        $this->postJson('/password/forgot/new', ['password' => 'new-pass-456'])->assertOk();

        $this->app['auth']->forgetGuards();
        $this->actingAs($user->fresh())->withSession(['password_hash_web' => $oldHash])->get('/')->assertRedirect(route('login'));
    }

    // --- No leaks --------------------------------------------------------------

    /**
     * @return array<string, array{string}>
     */
    public static function unusableAccounts(): array
    {
        return [
            'no account' => ['none'],
            'super admin' => ['super-admin'],
            'deactivated' => ['inactive'],
            'suspended school' => ['suspended'],
        ];
    }

    #[DataProvider('unusableAccounts')]
    public function test_numbers_without_a_usable_account_get_the_same_answer_and_no_sms(string $case): void
    {
        match ($case) {
            'super-admin' => $this->userWithRole(Role::SuperAdmin, ['phone' => '0712345678']),
            'inactive' => $this->teacher(['is_active' => false]),
            'suspended' => $this->teacher(['school_id' => School::factory()->suspended()]),
            default => null,
        };

        $this->postJson('/password/forgot', ['phone' => '0712345678'])
            ->assertOk()
            ->assertJson(['message' => __('auth.reset.code_sent_if_account'), 'redirect' => route('password.forgot.verify')]);

        $this->assertCount(0, $this->sms->sent);
        $this->get('/password/forgot/verify')->assertOk()->assertSee('0712345678');

        // Any code is simply "not right", exactly like a wrong code for a real account.
        $this->postJson('/password/forgot/verify', ['code' => '123456'])
            ->assertJsonValidationErrors(['code' => trans_choice('otp.code_wrong', 4, ['count' => 4])]);

        $this->travel(61)->seconds();
        $this->postJson('/password/forgot/verify/resend')->assertOk();
        $this->assertCount(0, $this->sms->sent);
    }

    public function test_an_invalid_phone_format_is_reported(): void
    {
        $this->postJson('/password/forgot', ['phone' => '0812345678'])->assertJsonValidationErrors('phone');
    }

    // --- Codes ------------------------------------------------------------------

    public function test_five_wrong_codes_cancel_the_code(): void
    {
        $this->teacher();
        $this->postJson('/password/forgot', ['phone' => '0712345678']);
        $right = $this->sms->lastCode();

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/password/forgot/verify', ['code' => $this->wrongCode()]);
        }

        $this->postJson('/password/forgot/verify', ['code' => $right])->assertJsonValidationErrors(['code' => __('otp.code_locked')]);
        $this->assertSame(5, AuditLog::query()->where('action', 'user.password_reset_failed')->count());
    }

    public function test_expired_codes_and_resets_are_refused(): void
    {
        $this->teacher();
        $this->postJson('/password/forgot', ['phone' => '0712345678']);

        $this->travel(11)->minutes();
        $this->postJson('/password/forgot/verify', ['code' => $this->sms->lastCode()])
            ->assertJsonValidationErrors(['code' => __('otp.code_expired')]);

        $this->travel(20)->minutes();
        $this->postJson('/password/forgot/verify', ['code' => $this->sms->lastCode()])
            ->assertJson(['redirect' => route('password.forgot')]);
    }

    public function test_a_new_code_needs_a_60_second_wait(): void
    {
        $this->teacher();
        $this->postJson('/password/forgot', ['phone' => '0712345678']);

        $this->postJson('/password/forgot/verify/resend')->assertJsonValidationErrors('code');

        $this->travel(61)->seconds();
        $this->postJson('/password/forgot/verify/resend')->assertOk();
        $this->assertCount(2, $this->sms->sent);
    }

    // --- Limits -----------------------------------------------------------------

    public function test_the_phone_limit_is_shared_with_signup(): void
    {
        $this->teacher();

        for ($i = 0; $i < 3; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => "41.90.4.{$i}"])->postJson('/signup', [
                'name' => 'Someone', 'phone' => '0712345678', 'password' => 'secret-pass-1', 'accept_legal' => '1',
            ])->assertOk();
        }

        $this->withServerVariables(['REMOTE_ADDR' => '41.90.4.9'])
            ->postJson('/password/forgot', ['phone' => '0712345678'])
            ->assertJsonValidationErrors('phone');
        $this->assertCount(3, $this->sms->sent);
    }

    public function test_at_most_10_resets_per_ip_per_hour(): void
    {
        for ($i = 0; $i < StartPasswordReset::MAX_PER_IP_PER_HOUR; $i++) {
            $this->postJson('/password/forgot', ['phone' => sprintf('07000000%02d', $i)])->assertOk();
        }

        $this->postJson('/password/forgot', ['phone' => '0799999999'])->assertJsonValidationErrors('phone');
    }

    // --- Guards ------------------------------------------------------------------

    public function test_the_new_password_screen_needs_a_verified_code(): void
    {
        $this->teacher();

        $this->get('/password/forgot/new')->assertRedirect(route('password.forgot'));

        $this->postJson('/password/forgot', ['phone' => '0712345678']);
        $this->get('/password/forgot/new')->assertRedirect(route('password.forgot'));
        $this->postJson('/password/forgot/new', ['password' => 'new-pass-456'])->assertJson(['redirect' => route('password.forgot')]);

        $this->assertTrue(Hash::check('old-pass-123', User::query()->sole()->password));
    }

    public function test_a_reset_from_another_browser_cannot_be_used(): void
    {
        $this->teacher();
        $this->postJson('/password/forgot', ['phone' => '0712345678']);
        $code = $this->sms->lastCode();

        $this->flushSession();

        $this->postJson('/password/forgot/verify', ['code' => $code])->assertJson(['redirect' => route('password.forgot')]);
        $this->assertNull(PasswordResetCode::query()->sole()->verified_at);
    }

    public function test_the_new_password_cannot_be_the_phone_or_the_current_one(): void
    {
        $this->teacher();
        $this->postJson('/password/forgot', ['phone' => '0712345678']);
        $this->postJson('/password/forgot/verify', ['code' => $this->sms->lastCode()]);

        $this->postJson('/password/forgot/new', ['password' => '254712345678'])
            ->assertJsonValidationErrors(['password' => __('validation.not_phone_number')]);
        $this->postJson('/password/forgot/new', ['password' => 'old-pass-123'])
            ->assertJsonValidationErrors(['password' => __('validation.not_current_password')]);
        $this->postJson('/password/forgot/new', ['password' => 'short'])->assertJsonValidationErrors('password');
    }

    public function test_signed_in_users_are_sent_home(): void
    {
        $this->signInAsTeacher();

        $this->get('/password/forgot')->assertRedirect(route('home'));
    }

    public function test_expired_resets_are_pruned_daily(): void
    {
        $this->teacher();
        $this->postJson('/password/forgot', ['phone' => '0712345678']);
        $this->travel(31)->minutes();

        $this->artisan('teos:prune-password-resets')->assertSuccessful();

        $this->assertSame(0, PasswordResetCode::query()->count());
    }
}
