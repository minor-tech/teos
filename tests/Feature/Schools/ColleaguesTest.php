<?php

// tests/Feature/Schools/ColleaguesTest.php

namespace Tests\Feature\Schools;

use App\Actions\Schools\CountColleagues;
use App\Models\School;
use App\Models\User;
use Tests\TestCase;

class ColleaguesTest extends TestCase
{
    public function test_it_counts_active_users_and_can_leave_one_out(): void
    {
        $school = School::factory()->create();
        $me = User::factory()->create(['school_id' => $school->id]);
        User::factory()->count(2)->create(['school_id' => $school->id]);
        User::factory()->inactive()->create(['school_id' => $school->id]);
        User::factory()->create();

        $this->assertSame(3, app(CountColleagues::class)->handle($school));
        $this->assertSame(2, app(CountColleagues::class)->handle($school, except: $me));
    }

    public function test_home_shows_how_many_colleagues_use_teos(): void
    {
        $school = School::factory()->create(['name' => 'Kamukunji Junior School']);
        User::factory()->count(3)->create(['school_id' => $school->id]);
        $this->signInAsTeacher($school);

        $this->get('/')->assertOk()->assertSee(trans_choice('home.colleagues', 3, ['count' => 3, 'school' => 'Kamukunji Junior School']));
    }

    public function test_home_says_when_you_are_the_first_teacher(): void
    {
        $school = School::factory()->create(['name' => 'Kamukunji Junior School']);
        $this->signInAsTeacher($school);

        $this->get('/')->assertSee(trans_choice('home.colleagues', 0, ['school' => 'Kamukunji Junior School']));
    }

    public function test_the_super_admin_sees_no_colleague_line(): void
    {
        $this->signInAsSuperAdmin();

        $this->get('/')->assertRedirect(route('admin.home'));
        $this->get('/admin')->assertOk()->assertDontSee('colleague');
    }

    public function test_the_count_uses_single_and_plural_wording(): void
    {
        $this->assertSame('You and 1 colleague from X use TEOS.', trans_choice('home.colleagues', 1, ['count' => 1, 'school' => 'X']));
        $this->assertSame('You and 4 colleagues from X use TEOS.', trans_choice('home.colleagues', 4, ['count' => 4, 'school' => 'X']));
        $this->assertSame('1 colleague uses TEOS', trans_choice('signup.colleagues', 1, ['count' => 1]));
    }
}
