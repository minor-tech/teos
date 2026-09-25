<?php

// tests/Feature/Signup/SignupLimitsTest.php

namespace Tests\Feature\Signup;

use App\Models\PendingSignup;
use Illuminate\Testing\TestResponse;
use Tests\Fakes\FakeSmsSender;
use Tests\TestCase;

class SignupLimitsTest extends TestCase
{
    private FakeSmsSender $sms;

    protected function setUp(): void
    {
        parent::setUp();

        $this->sms = $this->fakeSms();
    }

    private function start(string $phone = '0712345678', string $ip = '41.90.1.2'): TestResponse
    {
        return $this->withServerVariables(['REMOTE_ADDR' => $ip])->postJson('/signup', [
            'name' => 'Amina Wanjiru',
            'phone' => $phone,
            'password' => 'secret-pass-1',
            'accept_legal' => '1',
        ]);
    }

    public function test_a_new_code_needs_a_60_second_wait(): void
    {
        $this->start()->assertOk();

        $this->postJson('/signup/verify/resend')->assertJsonValidationErrors('code');
        $this->assertCount(1, $this->sms->sent);

        $this->travel(61)->seconds();

        $this->postJson('/signup/verify/resend')->assertOk();
        $this->assertCount(2, $this->sms->sent);
        $this->assertSame(2, PendingSignup::query()->sole()->otp_sends);
    }

    public function test_a_new_code_replaces_the_old_one_and_resets_the_tries(): void
    {
        $this->start()->assertOk();
        $oldCode = $this->sms->lastCode();
        $this->postJson('/signup/verify', ['code' => $oldCode === '000000' ? '111111' : '000000']);

        $this->travel(61)->seconds();
        $this->postJson('/signup/verify/resend')->assertOk();

        $this->assertSame(0, PendingSignup::query()->sole()->otp_attempts);
        if ($oldCode !== $this->sms->lastCode()) {
            $this->postJson('/signup/verify', ['code' => $oldCode])->assertJsonValidationErrors('code');
        }
        $this->postJson('/signup/verify', ['code' => $this->sms->lastCode()])->assertOk();
    }

    public function test_at_most_3_codes_per_phone_per_hour(): void
    {
        $this->start()->assertOk();

        foreach ([1, 2] as $i) {
            $this->travel(61)->seconds();
            $this->postJson('/signup/verify/resend')->assertOk();
        }

        $this->travel(61)->seconds();
        $this->postJson('/signup/verify/resend')->assertJsonValidationErrors('code');
        $this->assertCount(3, $this->sms->sent);
    }

    public function test_the_phone_limit_also_applies_when_starting_again(): void
    {
        for ($i = 0; $i < 3; $i++) {
            $this->start(ip: "41.90.1.{$i}")->assertOk();
        }

        $this->start(ip: '41.90.1.9')->assertJsonValidationErrors('phone');
        $this->assertCount(3, $this->sms->sent);
    }

    public function test_at_most_5_codes_per_phone_per_day(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->start(ip: "41.90.2.{$i}")->assertOk();
            $this->travel(61)->minutes();
        }

        $this->start(ip: '41.90.2.9')->assertJsonValidationErrors('phone');
        $this->assertCount(5, $this->sms->sent);
    }

    public function test_at_most_10_signups_per_ip_per_hour(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->start(sprintf('07000000%02d', $i))->assertOk();
        }

        $this->start('0799999999')->assertJsonValidationErrors('phone');
        $this->assertCount(10, $this->sms->sent);
    }

    public function test_the_daily_cap_stops_all_codes(): void
    {
        config(['teos.sms.daily_cap' => 2]);

        $this->start('0700000001', '41.90.3.1')->assertOk();
        $this->start('0700000002', '41.90.3.2')->assertOk();

        $this->start('0700000003', '41.90.3.3')
            ->assertJsonValidationErrors(['phone' => __('signup.sms_unavailable')]);
        $this->assertCount(2, $this->sms->sent);
        $this->assertSame(0, PendingSignup::query()->where('phone', '+254700000003')->count());
    }

    public function test_the_signup_routes_have_a_backstop_rate_limit(): void
    {
        for ($i = 0; $i < 30; $i++) {
            $this->postJson('/signup/verify', ['code' => '123456']);
        }

        $this->postJson('/signup/verify', ['code' => '123456'])->assertStatus(429);
    }
}
