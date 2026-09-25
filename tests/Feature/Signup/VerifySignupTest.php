<?php

// tests/Feature/Signup/VerifySignupTest.php

namespace Tests\Feature\Signup;

use App\Http\Controllers\SignupController;
use App\Models\AuditLog;
use App\Models\PendingSignup;
use App\Models\User;
use Tests\Fakes\FakeSmsSender;
use Tests\TestCase;

class VerifySignupTest extends TestCase
{
    private FakeSmsSender $sms;

    protected function setUp(): void
    {
        parent::setUp();

        $this->sms = $this->fakeSms();
    }

    private function startSignup(string $phone = '0712345678'): PendingSignup
    {
        $this->postJson('/signup', [
            'name' => 'Amina Wanjiru',
            'phone' => $phone,
            'password' => 'secret-pass-1',
            'accept_legal' => '1',
        ])->assertOk();

        return PendingSignup::query()->sole();
    }

    private function wrongCode(): string
    {
        return $this->sms->lastCode() === '000000' ? '111111' : '000000';
    }

    public function test_the_code_page_shows_where_the_code_went(): void
    {
        $this->startSignup();

        $this->get('/signup/verify')->assertOk()->assertSee('0712345678')->assertSee('one-time-code', false);
    }

    public function test_the_code_page_without_a_signup_sends_you_back(): void
    {
        $this->get('/signup/verify')->assertRedirect(route('signup'))->assertSessionHas('warning', __('signup.expired'));
    }

    public function test_the_right_code_verifies_the_phone(): void
    {
        $signup = $this->startSignup();

        $this->postJson('/signup/verify', ['code' => $this->sms->lastCode()])
            ->assertOk()
            ->assertJson(['redirect' => route('signup.school')]);

        $this->assertNotNull($signup->fresh()->phone_verified_at);
        $this->assertNull($signup->fresh()->otp_hash);
        $this->assertSame(0, User::query()->count());
        $this->get('/signup/verify')->assertRedirect(route('signup.school'));
        $this->assertSame(1, AuditLog::query()->where('action', 'signup.verified')->count());
    }

    public function test_a_wrong_code_counts_down_the_tries(): void
    {
        $signup = $this->startSignup();

        $this->postJson('/signup/verify', ['code' => $this->wrongCode()])
            ->assertJsonValidationErrors(['code' => trans_choice('signup.code_wrong', 4, ['count' => 4])]);

        $this->assertSame(1, $signup->fresh()->otp_attempts);
        $this->assertNull($signup->fresh()->phone_verified_at);
    }

    public function test_five_wrong_tries_cancel_the_code_even_the_right_one(): void
    {
        $this->startSignup();
        $rightCode = $this->sms->lastCode();

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/signup/verify', ['code' => $this->wrongCode()]);
        }

        $this->postJson('/signup/verify', ['code' => $rightCode])
            ->assertJsonValidationErrors(['code' => __('signup.code_locked')]);
    }

    public function test_an_expired_code_is_refused(): void
    {
        $this->startSignup();

        $this->travel(11)->minutes();

        $this->postJson('/signup/verify', ['code' => $this->sms->lastCode()])
            ->assertJsonValidationErrors(['code' => __('signup.code_expired')]);
    }

    public function test_an_expired_signup_must_start_again(): void
    {
        $this->startSignup();

        $this->travel(61)->minutes();

        $this->postJson('/signup/verify', ['code' => $this->sms->lastCode()])
            ->assertJson(['redirect' => route('signup')]);
        $this->assertNull(session(SignupController::SESSION_KEY));
    }

    public function test_an_existing_account_is_revealed_only_after_the_code_is_right(): void
    {
        User::factory()->create(['phone' => '0712345678']);
        $this->startSignup();

        $this->postJson('/signup/verify', ['code' => $this->sms->lastCode()])
            ->assertOk()
            ->assertJson(['message' => __('signup.phone_taken'), 'redirect' => route('login')]);

        $this->assertSame(0, PendingSignup::query()->count());
        $this->assertNull(session(SignupController::SESSION_KEY));
        $this->assertSame(1, User::query()->count());
        $this->get('/login')->assertSee(__('signup.phone_taken'));
    }

    public function test_a_signup_from_another_browser_cannot_be_used(): void
    {
        $this->startSignup();
        $code = $this->sms->lastCode();

        // A different browser has no pending signup in its session.
        $this->flushSession();

        $this->postJson('/signup/verify', ['code' => $code])->assertJson(['redirect' => route('signup')]);
        $this->assertNull(PendingSignup::query()->sole()->phone_verified_at);
    }
}
