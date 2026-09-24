<?php

// tests/Feature/Auth/PasswordChangeTest.php

namespace Tests\Feature\Auth;

use App\Events\PasswordChanged;
use App\Models\User;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PasswordChangeTest extends TestCase
{
    private function user(bool $mustChange = false): User
    {
        return User::factory()->create([
            'phone' => '0712345678',
            'password' => 'old-pass-123',
            'must_change_password' => $mustChange,
        ]);
    }

    /**
     * @param  array<string, string>  $overrides
     * @return array<string, string>
     */
    private function payload(array $overrides = []): array
    {
        return [
            'current_password' => 'old-pass-123',
            'password' => 'new-pass-456',
            'password_confirmation' => 'new-pass-456',
            ...$overrides,
        ];
    }

    public function test_every_page_redirects_to_the_change_screen_while_a_change_is_required(): void
    {
        $this->signIn($this->user(mustChange: true));

        $this->get('/')->assertRedirect(route('password.change'));
        $this->getJson('/')->assertForbidden()->assertJson(['redirect' => route('password.change')]);
        $this->get('/password/change')->assertOk()->assertSee(__('auth.must_change_password'));
    }

    public function test_signing_out_is_allowed_while_a_change_is_required(): void
    {
        $this->signIn($this->user(mustChange: true));

        $this->post('/logout')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_changing_the_password_clears_the_requirement(): void
    {
        Event::fake([PasswordChanged::class]);
        $user = $this->signIn($this->user(mustChange: true));

        $this->putJson('/password/change', $this->payload())
            ->assertOk()
            ->assertJson(['redirect' => route('home')]);

        $user->refresh();
        $this->assertFalse($user->must_change_password);
        $this->assertNotNull($user->password_changed_at);
        $this->assertTrue(Hash::check('new-pass-456', $user->password));
        $this->get('/')->assertOk();
        Event::assertDispatched(PasswordChanged::class, fn (PasswordChanged $event) => $event->user->is($user));
    }

    public function test_the_current_password_is_required(): void
    {
        $this->signIn($this->user());

        $this->putJson('/password/change', $this->payload(['current_password' => 'not-it']))
            ->assertJsonValidationErrors('current_password');
    }

    /**
     * @return array<string, array{string}>
     */
    public static function phoneFormats(): array
    {
        return [
            '07 local' => ['0712345678'],
            '254' => ['254712345678'],
            '+254' => ['+254712345678'],
            'with spaces' => ['0712 345 678'],
        ];
    }

    #[DataProvider('phoneFormats')]
    public function test_the_new_password_cannot_be_the_phone_number_in_any_format(string $phone): void
    {
        $this->signIn($this->user());

        $this->putJson('/password/change', $this->payload(['password' => $phone, 'password_confirmation' => $phone]))
            ->assertJsonValidationErrors(['password' => __('validation.not_phone_number')]);
    }

    public function test_the_new_password_cannot_be_the_current_one(): void
    {
        $this->signIn($this->user());

        $this->putJson('/password/change', $this->payload(['password' => 'old-pass-123', 'password_confirmation' => 'old-pass-123']))
            ->assertJsonValidationErrors(['password' => __('validation.not_current_password')]);
    }

    public function test_the_new_password_needs_at_least_8_characters_and_a_matching_confirmation(): void
    {
        $this->signIn($this->user());

        $this->putJson('/password/change', $this->payload(['password' => 'short', 'password_confirmation' => 'short']))
            ->assertJsonValidationErrors('password');

        $this->putJson('/password/change', $this->payload(['password_confirmation' => 'different-789']))
            ->assertJsonValidationErrors('password');
    }

    public function test_other_devices_are_signed_out_after_a_change(): void
    {
        $user = $this->user();
        $oldHash = $user->password;
        $oldRememberToken = $user->getRememberToken();

        $this->signIn($user);
        $this->putJson('/password/change', $this->payload())->assertOk();

        $user->refresh();
        $this->assertNotSame($oldRememberToken, $user->getRememberToken());

        // Control: a session holding the current password hash stays signed in.
        $this->app['auth']->forgetGuards();
        $this->actingAs($user)
            ->withSession(['password_hash_web' => $user->password])
            ->get('/')
            ->assertOk();

        // Another device's session still holds the old password hash.
        $this->app['auth']->forgetGuards();
        $this->actingAs($user)
            ->withSession(['password_hash_web' => $oldHash])
            ->get('/')
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }
}
