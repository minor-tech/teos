<?php

// tests/Feature/Auth/ActiveUserTest.php

namespace Tests\Feature\Auth;

use App\Enums\SchoolStatus;
use App\Models\School;
use App\Models\User;
use App\Support\CurrentSchool;
use Illuminate\Database\Eloquent\MassAssignmentException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Route;
use InvalidArgumentException;
use Tests\TestCase;

class ActiveUserTest extends TestCase
{
    public function test_a_user_deactivated_mid_session_is_signed_out_on_the_next_request(): void
    {
        $user = $this->signIn();
        $this->get('/')->assertOk();

        $user->forceFill(['is_active' => false])->save();

        $this->get('/')
            ->assertRedirect(route('login'))
            ->assertSessionHas('error', __('auth.deactivated'));
        $this->assertGuest();
    }

    public function test_a_deactivated_user_gets_json_with_a_redirect_from_background_saves(): void
    {
        $this->signIn(User::factory()->inactive()->create());

        $this->getJson('/')
            ->assertUnauthorized()
            ->assertJson(['message' => __('auth.deactivated'), 'redirect' => route('login')]);
    }

    public function test_users_are_signed_out_when_their_school_is_suspended(): void
    {
        $user = $this->signIn();

        School::query()->whereKey($user->school_id)->update(['status' => SchoolStatus::Suspended->value]);

        $this->get('/')
            ->assertRedirect(route('login'))
            ->assertSessionHas('error', __('auth.school_suspended'));
        $this->assertGuest();
    }

    public function test_the_current_school_is_set_from_the_signed_in_user(): void
    {
        Route::middleware('web')->get('/_test/current-school', fn () => (string) app(CurrentSchool::class)->id());
        $user = $this->signIn();

        $this->get('/_test/current-school')->assertSeeText((string) $user->school_id);
    }

    public function test_the_current_school_is_left_empty_for_the_super_admin(): void
    {
        Route::middleware('web')->get('/_test/current-school', fn () => app(CurrentSchool::class)->has() ? 'set' : 'empty');
        $this->signInAsSuperAdmin();

        $this->get('/_test/current-school')->assertSeeText('empty');
    }

    public function test_a_signed_in_user_without_a_school_who_is_not_super_admin_is_signed_out(): void
    {
        $this->signIn(User::factory()->withoutSchool()->create());

        $this->get('/')
            ->assertRedirect(route('login'))
            ->assertSessionHas('error', __('auth.not_set_up'));
        $this->assertGuest();
    }

    public function test_school_id_active_flag_and_password_flag_cannot_be_mass_assigned(): void
    {
        $user = User::factory()->create();

        foreach (['school_id' => 999, 'is_active' => false, 'must_change_password' => true] as $field => $value) {
            try {
                $user->fill([$field => $value]);
                $this->fail("[{$field}] should not be mass assignable.");
            } catch (MassAssignmentException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_phone_is_stored_in_international_form_and_displayed_locally(): void
    {
        $user = User::factory()->create(['phone' => '0712 345 678']);

        $this->assertSame('+254712345678', $user->phone);
        $this->assertSame('0712345678', $user->phone_display);
        $this->assertDatabaseHas('users', ['id' => $user->id, 'phone' => '+254712345678']);
    }

    public function test_an_invalid_phone_cannot_be_stored(): void
    {
        $this->expectException(InvalidArgumentException::class);

        User::factory()->create(['phone' => '0812345678']);
    }

    public function test_every_user_needs_a_phone(): void
    {
        $this->expectException(InvalidArgumentException::class);

        User::factory()->create(['phone' => null]);
    }

    public function test_the_same_phone_cannot_be_used_twice_in_any_format(): void
    {
        User::factory()->create(['phone' => '0712345678']);

        $this->expectException(UniqueConstraintViolationException::class);

        User::factory()->create(['phone' => '+254712345678']);
    }
}
