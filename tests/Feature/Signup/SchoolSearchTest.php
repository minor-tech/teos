<?php

// tests/Feature/Signup/SchoolSearchTest.php

namespace Tests\Feature\Signup;

use App\Models\School;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\Support\CreatesPendingSignups;
use Tests\TestCase;

class SchoolSearchTest extends TestCase
{
    use CreatesPendingSignups;

    private function search(string $county, string $q): array
    {
        return $this->getJson('/signup/school/search?'.http_build_query(['county' => $county, 'q' => $q]))
            ->assertOk()
            ->json('results');
    }

    public function test_it_finds_schools_by_county_and_part_of_the_name(): void
    {
        $this->pendingSignupInSession();
        $kamukunji = School::factory()->create(['name' => 'Kamukunji Junior School', 'county' => 'Nairobi City', 'sub_county' => 'Kamukunji']);
        School::factory()->create(['name' => 'Kamukunji Junior School', 'county' => 'Kiambu']);
        School::factory()->create(['name' => 'Moi Avenue JS', 'county' => 'Nairobi City']);

        $results = $this->search('Nairobi City', 'kamu');

        $this->assertSame([[
            'id' => $kamukunji->id,
            'name' => 'Kamukunji Junior School',
            'sub_county' => 'Kamukunji',
            'colleagues' => trans_choice('signup.colleagues', 0),
            'url' => route('signup.school.confirm', $kamukunji),
        ]], $results);
    }

    public function test_it_matches_short_forms_of_the_name(): void
    {
        $this->pendingSignupInSession();
        School::factory()->create(['name' => 'Kamukunji Junior School', 'county' => 'Nairobi City']);

        $this->assertCount(1, $this->search('Nairobi City', 'Kamukunji J.S.'));
    }

    public function test_results_show_how_many_colleagues_use_teos(): void
    {
        $this->pendingSignupInSession();
        $school = School::factory()->create(['name' => 'Kamukunji Junior School', 'county' => 'Nairobi City']);
        User::factory()->count(3)->create(['school_id' => $school->id]);
        User::factory()->inactive()->create(['school_id' => $school->id]);

        $this->assertSame(trans_choice('signup.colleagues', 3, ['count' => 3]), $this->search('Nairobi City', 'kamu')[0]['colleagues']);
    }

    public function test_colleague_counts_use_one_query_however_many_schools_match(): void
    {
        $this->pendingSignupInSession();
        $queriesFor = function (int $schools): int {
            School::query()->delete();
            School::factory()->count($schools)->sequence(fn ($sequence) => ['name' => "Riverside {$sequence->index} School", 'county' => 'Nakuru'])->create();

            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->search('Nakuru', 'river');
            DB::disableQueryLog();

            return count(DB::getQueryLog());
        };

        $this->assertSame($queriesFor(2), $queriesFor(12));
    }

    public function test_it_returns_at_most_20_schools(): void
    {
        $this->pendingSignupInSession();
        School::factory()->count(25)->sequence(fn ($sequence) => ['name' => "Riverside {$sequence->index} School", 'county' => 'Nakuru'])->create();

        $this->assertCount(20, $this->search('Nakuru', 'river'));
    }

    public function test_suspended_schools_are_hidden(): void
    {
        $this->pendingSignupInSession();
        School::factory()->suspended()->create(['name' => 'Kamukunji Junior School', 'county' => 'Nairobi City']);

        $this->assertSame([], $this->search('Nairobi City', 'kamu'));
    }

    public function test_it_needs_two_letters_and_a_real_county(): void
    {
        $this->pendingSignupInSession();
        School::factory()->create(['name' => 'Kamukunji Junior School', 'county' => 'Nairobi City']);

        $this->assertSame([], $this->search('Nairobi City', 'k'));
        $this->assertSame([], $this->search('Atlantis', 'kamu'));
    }

    public function test_like_wildcards_are_treated_as_text(): void
    {
        $this->pendingSignupInSession();
        School::factory()->create(['name' => 'Kamukunji Junior School', 'county' => 'Nairobi City']);

        $this->assertSame([], $this->search('Nairobi City', '%%'));
    }

    public function test_search_needs_a_verified_signup(): void
    {
        School::factory()->create(['name' => 'Kamukunji Junior School', 'county' => 'Nairobi City']);

        $this->getJson('/signup/school/search?county=Nairobi+City&q=kamu')->assertForbidden();

        $this->pendingSignupInSession(verified: false);
        $this->getJson('/signup/school/search?county=Nairobi+City&q=kamu')->assertForbidden();
    }

    public function test_the_school_page_works_without_javascript(): void
    {
        $this->pendingSignupInSession();
        School::factory()->create(['name' => 'Kamukunji Junior School', 'county' => 'Nairobi City']);

        $this->get('/signup/school?county=Nairobi+City&q=kamu')
            ->assertOk()
            ->assertSee('Kamukunji Junior School')
            ->assertSee(route('signup.school.confirm', School::query()->sole()));
    }

    public function test_a_verified_phone_goes_straight_to_the_school_step(): void
    {
        $this->pendingSignupInSession();

        $this->get('/signup/verify')->assertRedirect(route('signup.school'));
    }

    public function test_the_school_step_needs_a_verified_phone(): void
    {
        $this->pendingSignupInSession(verified: false);

        $this->get('/signup/school')->assertRedirect(route('signup'));
        $this->get('/signup/school/new')->assertRedirect(route('signup'));
    }
}
