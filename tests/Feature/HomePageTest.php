<?php

// tests/Feature/HomePageTest.php

namespace Tests\Feature;

use Tests\TestCase;

class HomePageTest extends TestCase
{
    public function test_guests_are_sent_to_the_login_page(): void
    {
        $this->get('/')->assertRedirect(route('login'));
    }

    public function test_home_page_greets_the_signed_in_user(): void
    {
        $user = $this->signIn();

        $this->get('/')
            ->assertOk()
            ->assertSee(__('home.greeting', ['name' => $user->name]))
            ->assertSee(__('home.coming_soon'));
    }

    public function test_home_page_uses_the_shared_layout(): void
    {
        $this->signIn();

        $this->get('/')
            ->assertOk()
            ->assertSee('class="teos-topbar"', false)
            ->assertSee('class="teos-bottomnav"', false)
            ->assertSee('id="main"', false)
            ->assertSee('data-teos-flash', false)
            ->assertSee('name="csrf-token"', false)
            ->assertSee(__('auth.logout'));
    }

    public function test_flash_messages_are_shown(): void
    {
        $this->signIn();

        $this->withSession(['success' => 'Attendance saved.', 'error' => 'Not saved.'])
            ->get('/')
            ->assertSee('Attendance saved.')
            ->assertSee('alert-success', false)
            ->assertSee('Not saved.')
            ->assertSee('alert-danger', false);
    }

    public function test_health_check_is_plain_text(): void
    {
        $this->get('/up')
            ->assertOk()
            ->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
            ->assertSeeText('OK');
    }
}
