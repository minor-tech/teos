<?php

// tests/Feature/Auth/LoginTest.php

namespace Tests\Feature\Auth;

use App\Enums\Role;
use App\Events\LoginFailed;
use App\Models\School;
use App\Models\User;
use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\Event;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class LoginTest extends TestCase
{
    private function teacher(array $attributes = []): User
    {
        return User::factory()->create([
            'phone' => '0712345678',
            'email' => 'amina@example.com',
            'password' => 'secret-pass-1',
            ...$attributes,
        ]);
    }

    public function test_login_page_loads_for_guests(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee(__('auth.login.login'))
            ->assertSee('data-teos-safe-form', false);
    }

    public function test_signed_in_users_are_sent_home_from_the_login_page(): void
    {
        $this->signIn();

        $this->get('/login')->assertRedirect(route('home'));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function loginFormats(): array
    {
        return [
            '07 local' => ['0712345678'],
            '254' => ['254712345678'],
            '+254' => ['+254712345678'],
            'with spaces' => ['0712 345 678'],
            'email' => ['amina@example.com'],
            'email in capitals' => ['  Amina@Example.COM '],
        ];
    }

    #[DataProvider('loginFormats')]
    public function test_users_can_sign_in_with_phone_in_any_format_or_email(string $login): void
    {
        $user = $this->teacher();

        $this->postJson('/login', ['login' => $login, 'password' => 'secret-pass-1'])
            ->assertOk()
            ->assertJson(['redirect' => route('home')]);

        $this->assertAuthenticatedAs($user);
    }

    public function test_sign_in_fires_the_login_event(): void
    {
        Event::fake([Login::class]);
        $this->teacher();

        $this->postJson('/login', ['login' => '0712345678', 'password' => 'secret-pass-1'])->assertOk();

        Event::assertDispatched(Login::class);
    }

    public function test_wrong_password_is_rejected_with_a_generic_message(): void
    {
        Event::fake([LoginFailed::class]);
        $this->teacher();

        $this->postJson('/login', ['login' => '0712345678', 'password' => 'wrong-password'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['login' => __('auth.failed')]);

        $this->assertGuest();
        Event::assertDispatched(LoginFailed::class, fn (LoginFailed $event) => $event->reason === LoginFailed::WRONG_DETAILS);
    }

    public function test_unknown_user_gets_the_same_generic_message(): void
    {
        $this->postJson('/login', ['login' => '0799999999', 'password' => 'anything'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['login' => __('auth.failed')]);
    }

    public function test_an_invalid_phone_number_gets_the_same_generic_message(): void
    {
        $this->postJson('/login', ['login' => '12345', 'password' => 'anything'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['login' => __('auth.failed')]);
    }

    public function test_deactivated_user_with_the_right_password_is_told_why(): void
    {
        $this->teacher(['is_active' => false]);

        $this->postJson('/login', ['login' => '0712345678', 'password' => 'secret-pass-1'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['login' => __('auth.deactivated')]);

        $this->assertGuest();
    }

    public function test_deactivated_user_with_a_wrong_password_gets_the_generic_message(): void
    {
        $this->teacher(['is_active' => false]);

        $this->postJson('/login', ['login' => '0712345678', 'password' => 'wrong-password'])
            ->assertJsonValidationErrors(['login' => __('auth.failed')]);
    }

    public function test_users_of_a_suspended_school_cannot_sign_in(): void
    {
        $this->teacher(['school_id' => School::factory()->suspended()]);

        $this->postJson('/login', ['login' => '0712345678', 'password' => 'secret-pass-1'])
            ->assertJsonValidationErrors(['login' => __('auth.school_suspended')]);

        $this->assertGuest();
    }

    public function test_the_super_admin_signs_in_without_a_school(): void
    {
        $user = $this->userWithRole(Role::SuperAdmin, ['phone' => '0712345678', 'password' => 'secret-pass-1']);

        $this->postJson('/login', ['login' => '0712345678', 'password' => 'secret-pass-1'])->assertOk();

        $this->assertAuthenticatedAs($user);
    }

    public function test_a_user_without_a_school_who_is_not_super_admin_cannot_sign_in(): void
    {
        $this->teacher(['school_id' => null]);

        $this->postJson('/login', ['login' => '0712345678', 'password' => 'secret-pass-1'])
            ->assertJsonValidationErrors(['login' => __('auth.not_set_up')]);

        $this->assertGuest();
    }

    public function test_a_super_admin_who_somehow_has_a_school_cannot_sign_in(): void
    {
        $this->userWithRole(Role::SuperAdmin, [
            'phone' => '0712345678',
            'password' => 'secret-pass-1',
            'school_id' => School::factory(),
        ]);

        $this->postJson('/login', ['login' => '0712345678', 'password' => 'secret-pass-1'])
            ->assertJsonValidationErrors(['login' => __('auth.not_set_up')]);
    }

    public function test_session_id_is_renewed_on_sign_in(): void
    {
        $this->teacher();
        $this->get('/login');
        $before = session()->getId();

        $this->post('/login', ['login' => '0712345678', 'password' => 'secret-pass-1']);

        $this->assertNotSame($before, session()->getId());
    }

    public function test_keep_me_signed_in_sets_a_remember_cookie(): void
    {
        $this->teacher();

        $response = $this->post('/login', ['login' => '0712345678', 'password' => 'secret-pass-1', 'remember' => '1']);

        $response->assertCookie(auth()->guard('web')->getRecallerName());
    }

    public function test_without_keep_me_signed_in_there_is_no_remember_cookie(): void
    {
        $this->teacher();

        $response = $this->post('/login', ['login' => '0712345678', 'password' => 'secret-pass-1']);

        $response->assertCookieMissing(auth()->guard('web')->getRecallerName());
    }

    public function test_sign_in_without_javascript_redirects_with_a_flash_message(): void
    {
        $this->teacher();

        $this->post('/login', ['login' => '0712345678', 'password' => 'secret-pass-1'])
            ->assertRedirect(route('home'))
            ->assertSessionHas('success', __('auth.signed_in'));
    }

    public function test_user_who_must_change_password_is_sent_to_the_change_screen(): void
    {
        $this->teacher(['must_change_password' => true]);

        $this->postJson('/login', ['login' => '0712345678', 'password' => 'secret-pass-1'])
            ->assertJson(['redirect' => route('password.change')]);
    }

    public function test_users_can_sign_out(): void
    {
        $this->signIn();

        $this->post('/logout')
            ->assertRedirect(route('login'))
            ->assertSessionHas('success', __('auth.signed_out'));

        $this->assertGuest();
    }
}
