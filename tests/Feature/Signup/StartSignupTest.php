<?php

// tests/Feature/Signup/StartSignupTest.php

namespace Tests\Feature\Signup;

use App\Http\Controllers\SignupController;
use App\Models\AuditLog;
use App\Models\PendingSignup;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Fakes\FakeSmsSender;
use Tests\TestCase;

class StartSignupTest extends TestCase
{
    private FakeSmsSender $sms;

    protected function setUp(): void
    {
        parent::setUp();

        $this->sms = $this->fakeSms();
    }

    /**
     * @param  array<string, string>  $overrides
     * @return array<string, string>
     */
    private function payload(array $overrides = []): array
    {
        return [
            'name' => 'Amina Wanjiru',
            'phone' => '0712345678',
            'tsc_number' => '123456',
            'password' => 'secret-pass-1',
            'accept_legal' => '1',
            ...$overrides,
        ];
    }

    public function test_the_signup_page_loads_for_guests_and_links_from_login(): void
    {
        $this->get('/signup')->assertOk()->assertSee(__('signup.title'))->assertSee('data-teos-reveal', false);
        $this->get('/login')->assertSee(route('signup'));
    }

    public function test_signed_in_users_are_sent_home(): void
    {
        $this->signIn();

        $this->get('/signup')->assertRedirect(route('home'));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function phoneFormats(): array
    {
        return [
            '07' => ['0712345678'],
            '254' => ['254712345678'],
            '+254' => ['+254712345678'],
            'spaces' => ['0712 345 678'],
        ];
    }

    #[DataProvider('phoneFormats')]
    public function test_starting_signup_creates_a_pending_signup_and_sends_a_code(string $phone): void
    {
        $this->postJson('/signup', $this->payload(['phone' => $phone]))
            ->assertOk()
            ->assertJson(['redirect' => route('signup.verify')]);

        $signup = PendingSignup::query()->sole();
        $this->assertSame('+254712345678', $signup->phone);
        $this->assertSame('Amina Wanjiru', $signup->name);
        $this->assertSame('123456', $signup->tsc_number);
        $this->assertTrue(Hash::check('secret-pass-1', $signup->password));
        $this->assertNull($signup->phone_verified_at);
        $this->assertTrue($signup->expires_at->between(now()->addMinutes(59), now()->addMinutes(61)));
        $this->assertSame($signup->id, session(SignupController::SESSION_KEY));
        $this->assertSame(0, User::query()->count());

        $this->assertCount(1, $this->sms->sent);
        $this->assertSame('+254712345678', $this->sms->sent[0]['phone']);
        $this->assertNotNull($this->sms->lastCode());
        $this->assertTrue(Hash::check($this->sms->lastCode(), $signup->otp_hash));
    }

    public function test_the_tsc_number_is_optional(): void
    {
        $this->postJson('/signup', $this->payload(['tsc_number' => '']))->assertOk();

        $this->assertNull(PendingSignup::query()->sole()->tsc_number);
    }

    /**
     * @return array<string, array{array<string, string>, string}>
     */
    public static function invalidInput(): array
    {
        return [
            'missing name' => [['name' => ''], 'name'],
            'invalid phone' => [['phone' => '0812345678'], 'phone'],
            'TSC with letters' => [['tsc_number' => 'TSC123'], 'tsc_number'],
            'TSC too long' => [['tsc_number' => '12345678901'], 'tsc_number'],
            'short password' => [['password' => 'short'], 'password'],
            'password is the phone' => [['password' => '254712345678'], 'password'],
        ];
    }

    #[DataProvider('invalidInput')]
    public function test_invalid_input_is_rejected_without_sending_a_code(array $overrides, string $field): void
    {
        $this->postJson('/signup', $this->payload($overrides))->assertJsonValidationErrors($field);

        $this->assertSame(0, PendingSignup::query()->count());
        $this->assertCount(0, $this->sms->sent);
    }

    public function test_an_existing_phone_is_not_revealed_at_this_step(): void
    {
        User::factory()->create(['phone' => '0712345678']);

        $this->postJson('/signup', $this->payload())->assertOk();

        $this->assertCount(1, $this->sms->sent);
    }

    public function test_starting_again_replaces_the_earlier_signup(): void
    {
        $this->postJson('/signup', $this->payload())->assertOk();
        $first = session(SignupController::SESSION_KEY);

        $this->postJson('/signup', $this->payload(['phone' => '0722000000']))->assertOk();

        $this->assertNull(PendingSignup::query()->find($first));
        $this->assertSame('+254722000000', PendingSignup::query()->sole()->phone);
    }

    public function test_signup_is_recorded_in_the_audit_log_without_the_password_or_code(): void
    {
        $this->postJson('/signup', $this->payload())->assertOk();

        $this->assertSame(['phone' => '+254712345678'], AuditLog::query()->where('action', 'signup.started')->sole()->details);
        $this->assertSame(1, AuditLog::query()->where('action', 'signup.code_sent')->count());

        $everything = AuditLog::query()->get()->toJson();
        $this->assertStringNotContainsString('secret-pass-1', $everything);
        $this->assertStringNotContainsString($this->sms->lastCode(), $everything);
    }
}
