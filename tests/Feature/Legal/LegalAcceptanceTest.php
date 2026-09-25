<?php

// tests/Feature/Legal/LegalAcceptanceTest.php

namespace Tests\Feature\Legal;

use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\LegalAcceptance;
use App\Models\PendingSignup;
use App\Models\School;
use App\Models\User;
use App\Support\LegalDocuments;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\CreatesPendingSignups;
use Tests\TestCase;

class LegalAcceptanceTest extends TestCase
{
    use CreatesPendingSignups;

    // --- The documents ------------------------------------------------------

    /**
     * @return array<string, array{string, string}>
     */
    public static function documents(): array
    {
        return [
            'terms' => ['/terms', 'legal.terms_title'],
            'privacy' => ['/privacy', 'legal.privacy_title'],
        ];
    }

    #[DataProvider('documents')]
    public function test_the_documents_are_public_and_marked_as_drafts(string $uri, string $title): void
    {
        $html = $this->get($uri)
            ->assertOk()
            ->assertSee(__($title))
            ->assertSee(__('legal.draft_banner'))
            ->getContent();

        $this->assertNoExternalAssets((string) $html, $uri);
    }

    public function test_the_privacy_notice_says_learner_data_is_held_for_the_school(): void
    {
        $this->get('/privacy')->assertSee("held on the school's behalf", false);
        $this->get('/terms')->assertSee("held on your school's behalf", false);
    }

    public function test_raw_html_in_a_document_is_escaped(): void
    {
        $this->assertStringNotContainsString('<script', LegalDocuments::html(LegalDocuments::TERMS));
    }

    // --- At signup ------------------------------------------------------------

    public function test_signup_needs_the_box_ticked_and_sends_no_code_without_it(): void
    {
        $sms = $this->fakeSms();

        $this->postJson('/signup', ['name' => 'Amina Wanjiru', 'phone' => '0712345678', 'password' => 'secret-pass-1'])
            ->assertJsonValidationErrors(['accept_legal' => __('legal.must_accept')]);

        $this->assertCount(0, $sms->sent);
        $this->assertSame(0, PendingSignup::query()->count());
    }

    public function test_the_signup_page_has_an_unticked_box_with_links(): void
    {
        $this->get('/signup')
            ->assertOk()
            ->assertSee('name="accept_legal"', false)
            ->assertDontSee('name="accept_legal" value="1" checked', false)
            ->assertSee(route('legal.terms'))
            ->assertSee(route('legal.privacy'));
    }

    public function test_the_acceptance_is_stored_with_the_pending_signup(): void
    {
        $this->fakeSms();

        $this->postJson('/signup', ['name' => 'Amina Wanjiru', 'phone' => '0712345678', 'password' => 'secret-pass-1', 'accept_legal' => '1'])->assertOk();

        $signup = PendingSignup::query()->sole();
        $this->assertSame('v1-draft', $signup->terms_version);
        $this->assertSame('v1-draft', $signup->privacy_version);
        $this->assertNotNull($signup->legal_accepted_at);
    }

    public function test_the_new_account_gets_one_acceptance_per_document_with_the_signup_time(): void
    {
        $this->syncPermissions();
        $acceptedAt = now()->subMinutes(5)->startOfSecond();
        $this->pendingSignupInSession(attributes: ['legal_accepted_at' => $acceptedAt]);
        $school = School::factory()->create();

        $this->withServerVariables(['REMOTE_ADDR' => '41.90.1.2'])
            ->postJson('/signup/school/join', ['school_id' => $school->id])
            ->assertOk();

        $user = User::query()->where('phone', '+254712345678')->sole();
        $rows = LegalAcceptance::query()->where('user_id', $user->id)->orderBy('document')->get();

        $this->assertSame(['privacy', 'terms'], $rows->pluck('document')->all());
        $this->assertSame(['v1-draft', 'v1-draft'], $rows->pluck('version')->all());
        $this->assertTrue($rows->every(fn (LegalAcceptance $row) => $row->accepted_at->equalTo($acceptedAt)));
        $this->assertTrue($rows->every(fn (LegalAcceptance $row) => $row->ip_address === '41.90.1.2'));
        $this->assertSame(1, AuditLog::query()->where('action', 'legal.accepted')->where('actor_id', $user->id)->count());
    }

    public function test_a_pending_signup_without_an_acceptance_cannot_finish(): void
    {
        $this->syncPermissions();
        $this->pendingSignupInSession(attributes: ['legal_accepted_at' => null]);

        $this->postJson('/signup/school/join', ['school_id' => School::factory()->create()->id])
            ->assertJsonValidationErrors('school_id');

        $this->assertSame(0, User::query()->count());
    }

    // --- Accepting again ------------------------------------------------------

    public function test_a_new_version_sends_teachers_to_accept_it(): void
    {
        $this->signInAsTeacher();
        config(['teos.legal.terms_version' => 'v2']);

        $this->get('/')->assertRedirect(route('legal.accept'));
        $this->getJson('/')->assertForbidden()->assertJson(['redirect' => route('legal.accept')]);
        $this->get('/password/change')->assertRedirect(route('legal.accept'));
    }

    public function test_the_documents_and_signing_out_stay_reachable(): void
    {
        $this->signInAsTeacher();
        config(['teos.legal.terms_version' => 'v2']);
        file_put_contents(resource_path('legal/en/terms-v2.md'), "# Terms\n\nVersion 2.");

        try {
            $this->get('/terms')->assertOk()->assertSee('Version 2.');
            $this->get('/privacy')->assertOk();
            $this->get('/legal/accept')->assertOk()->assertSee(__('legal.accept_title'));
            $this->post('/logout')->assertRedirect(route('login'));
        } finally {
            unlink(resource_path('legal/en/terms-v2.md'));
        }
    }

    public function test_accepting_the_new_version_lets_the_teacher_continue(): void
    {
        $user = $this->signInAsTeacher();
        config(['teos.legal.terms_version' => 'v2']);

        $this->postJson('/legal/accept', [])->assertJsonValidationErrors(['accept_legal' => __('legal.must_accept')]);

        $this->postJson('/legal/accept', ['accept_legal' => '1'])
            ->assertOk()
            ->assertJson(['redirect' => route('home')]);

        $this->assertTrue(LegalAcceptance::query()->where('user_id', $user->id)->where('document', 'terms')->where('version', 'v2')->exists());
        $this->get('/')->assertOk();
        $this->get('/legal/accept')->assertRedirect(route('home'));
    }

    public function test_existing_users_who_never_accepted_are_asked(): void
    {
        $this->signIn(User::factory()->withoutLegalAcceptance()->create());

        $this->get('/')->assertRedirect(route('legal.accept'));
    }

    public function test_the_super_admin_is_never_asked(): void
    {
        $this->signIn($this->userWithRole(Role::SuperAdmin, [])->fresh());
        LegalAcceptance::query()->delete();
        config(['teos.legal.terms_version' => 'v2']);

        $this->get('/')->assertRedirect(route('admin.home'));
        $this->get('/admin')->assertOk();
    }

    public function test_a_forced_password_change_comes_first(): void
    {
        $this->signIn(User::factory()->withoutLegalAcceptance()->mustChangePassword()->create());

        $this->get('/')->assertRedirect(route('password.change'));
    }
}
