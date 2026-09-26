<?php

// tests/Feature/Site/ContactTest.php

namespace Tests\Feature\Site;

use App\Mail\ContactMessageReceived;
use App\Models\ContactMessage;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ContactTest extends TestCase
{
    /**
     * @return array<string, string>
     */
    private function message(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Achieng Odhiambo',
            'phone' => '0712345678',
            'email' => 'achieng@example.com',
            'school' => 'Mwangaza Junior School',
            'message' => 'How do I start with my Grade 8 class?',
        ], $overrides);
    }

    public function test_the_contact_page_shows_the_form_and_the_placeholder_numbers(): void
    {
        $this->get('/contact')
            ->assertOk()
            ->assertSee('name="message"', false)
            ->assertSee('name="website"', false)
            ->assertSee('PLACEHOLDER');
    }

    public function test_a_message_is_saved_and_emailed_to_the_admin_address(): void
    {
        Mail::fake();
        config(['teos.contact.admin_email' => 'admin@teos.test']);

        $this->postJson('/contact', $this->message())
            ->assertOk()
            ->assertJson(['redirect' => route('contact.thanks')]);

        $message = ContactMessage::query()->sole();
        $this->assertSame('Achieng Odhiambo', $message->name);
        $this->assertSame('+254712345678', $message->phone);
        $this->assertNull($message->read_at);
        Mail::assertSent(ContactMessageReceived::class, fn ($mail) => $mail->hasTo('admin@teos.test') && $mail->contactMessage->is($message));
    }

    public function test_no_email_is_sent_until_the_admin_address_is_set_but_the_message_is_kept(): void
    {
        Mail::fake();
        config(['teos.contact.admin_email' => null]);

        $this->postJson('/contact', $this->message())->assertOk();

        $this->assertSame(1, ContactMessage::query()->count());
        Mail::assertNothingSent();
    }

    public function test_the_fields_are_checked(): void
    {
        $this->postJson('/contact', $this->message(['name' => '', 'phone' => '12', 'email' => 'not-an-email', 'message' => 'Hi']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'phone', 'email', 'message']);

        $this->assertSame(0, ContactMessage::query()->count());
    }

    public function test_a_bot_filling_the_hidden_field_is_quietly_dropped(): void
    {
        Mail::fake();
        config(['teos.contact.admin_email' => 'admin@teos.test']);

        $this->postJson('/contact', $this->message(['website' => 'https://spam.example']))->assertOk();

        $this->assertSame(0, ContactMessage::query()->count());
        Mail::assertNothingSent();
    }

    public function test_messages_are_rate_limited_per_network(): void
    {
        config(['teos.contact.per_hour' => 2]);

        $this->postJson('/contact', $this->message())->assertOk();
        $this->postJson('/contact', $this->message())->assertOk();
        $this->postJson('/contact', $this->message())->assertTooManyRequests();

        $this->assertSame(2, ContactMessage::query()->count());
    }

    public function test_a_request_cannot_mark_its_own_message_read(): void
    {
        $this->postJson('/contact', $this->message(['read_at' => now()->toDateTimeString(), 'ip_address' => '1.2.3.4']))->assertOk();

        $message = ContactMessage::query()->sole();
        $this->assertNull($message->read_at);
        $this->assertNotSame('1.2.3.4', $message->ip_address);
    }
}
