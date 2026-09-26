<?php

// tests/Feature/Admin/ContactMessagesTest.php

namespace Tests\Feature\Admin;

use App\Models\ContactMessage;
use Tests\TestCase;

class ContactMessagesTest extends TestCase
{
    private function message(string $name = 'Wanjiru Kamau', bool $read = false): ContactMessage
    {
        $message = new ContactMessage;
        $message->forceFill([
            'name' => $name,
            'phone' => '+254712345678',
            'email' => null,
            'school' => 'Tumaini Junior School',
            'message' => 'Can my whole school use TEOS?',
            'read_at' => $read ? now() : null,
        ])->save();

        return $message;
    }

    public function test_the_super_admin_sees_messages_with_unread_ones_marked(): void
    {
        $this->signInAsSuperAdmin();
        $this->message('Wanjiru Kamau');
        $this->message('Peter Otieno', read: true);

        $this->get('/admin/messages')
            ->assertOk()
            ->assertSee('Wanjiru Kamau')
            ->assertSee('Peter Otieno')
            ->assertSee(trans_choice('admin.messages.unread_count', 1, ['count' => 1]));

        $this->get('/admin/messages?unread=1')->assertSee('Wanjiru Kamau')->assertDontSee('Peter Otieno');
    }

    public function test_opening_a_message_marks_it_read(): void
    {
        $this->signInAsSuperAdmin();
        $message = $this->message();

        $this->get(route('admin.messages.show', $message))
            ->assertOk()
            ->assertSee('Can my whole school use TEOS?')
            ->assertSee('tel:+254712345678', false);

        $this->assertNotNull($message->fresh()->read_at);
    }

    public function test_the_menu_counts_unread_messages(): void
    {
        $this->signInAsSuperAdmin();
        $this->message();
        $this->message('Second sender');

        $this->get('/admin')->assertSee(__('nav.messages'))->assertSee('aria-label="'.trans_choice('admin.nav.waiting', 2, ['count' => 2]).'"', false);
    }

    public function test_teachers_and_school_admins_cannot_read_messages(): void
    {
        $message = $this->message();

        $this->signInAsTeacher();
        $this->get('/admin/messages')->assertForbidden();
        $this->get(route('admin.messages.show', $message))->assertForbidden();

        $this->signInAsSchoolAdmin();
        $this->get('/admin/messages')->assertForbidden();
        $this->assertNull($message->fresh()->read_at);
    }

    public function test_guests_are_sent_to_sign_in(): void
    {
        $this->get('/admin/messages')->assertRedirect(route('login'));
    }
}
