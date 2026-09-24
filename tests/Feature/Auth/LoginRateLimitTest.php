<?php

// tests/Feature/Auth/LoginRateLimitTest.php

namespace Tests\Feature\Auth;

use App\Actions\Auth\AttemptLogin;
use App\Models\User;
use Tests\TestCase;

class LoginRateLimitTest extends TestCase
{
    public function test_an_account_is_locked_for_a_minute_after_5_failed_tries(): void
    {
        User::factory()->create(['phone' => '0712345678', 'password' => 'secret-pass-1']);

        for ($i = 0; $i < AttemptLogin::MAX_PER_ACCOUNT; $i++) {
            $this->postJson('/login', ['login' => '0712345678', 'password' => 'wrong'])
                ->assertJsonValidationErrors(['login' => __('auth.failed')]);
        }

        // Even the right password is refused while locked.
        $this->postJson('/login', ['login' => '0712345678', 'password' => 'secret-pass-1'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.login.0', fn (string $message) => str_starts_with($message, 'Too many tries.'));

        $this->assertGuest();
    }

    public function test_the_lock_counts_every_format_of_the_same_phone_number(): void
    {
        foreach (['0712345678', '254712345678', '+254712345678', '0712 345 678', '0712-345-678'] as $format) {
            $this->postJson('/login', ['login' => $format, 'password' => 'wrong']);
        }

        $this->postJson('/login', ['login' => '0712345678', 'password' => 'wrong'])
            ->assertJsonPath('errors.login.0', fn (string $message) => str_starts_with($message, 'Too many tries.'));
    }

    public function test_an_ip_is_limited_after_20_failed_tries_across_accounts(): void
    {
        for ($i = 0; $i < AttemptLogin::MAX_PER_IP; $i++) {
            $this->postJson('/login', ['login' => sprintf('07000000%02d', $i), 'password' => 'wrong']);
        }

        $this->postJson('/login', ['login' => '0799999999', 'password' => 'wrong'])
            ->assertJsonPath('errors.login.0', fn (string $message) => str_starts_with($message, 'Too many tries.'));
    }

    public function test_a_successful_sign_in_resets_the_account_counter(): void
    {
        User::factory()->create(['phone' => '0712345678', 'password' => 'secret-pass-1']);

        for ($i = 0; $i < AttemptLogin::MAX_PER_ACCOUNT - 1; $i++) {
            $this->postJson('/login', ['login' => '0712345678', 'password' => 'wrong']);
        }

        $this->postJson('/login', ['login' => '0712345678', 'password' => 'secret-pass-1'])->assertOk();
        $this->post('/logout');

        $this->postJson('/login', ['login' => '0712345678', 'password' => 'wrong'])
            ->assertJsonValidationErrors(['login' => __('auth.failed')]);
    }
}
