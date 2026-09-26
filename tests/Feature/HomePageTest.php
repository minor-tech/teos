<?php

// tests/Feature/HomePageTest.php

namespace Tests\Feature;

use Tests\TestCase;

class HomePageTest extends TestCase
{
    public function test_guests_see_the_website(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee(__('site.hero.title_after'))
            ->assertSee(route('signup'), false)
            ->assertSee(route('login'), false)
            ->assertSee('<meta name="description"', false);
    }

    public function test_home_page_greets_the_signed_in_user(): void
    {
        $user = $this->signIn();

        $this->get('/')
            ->assertOk()
            ->assertSee(__('home.greeting', ['name' => $user->name]))
            ->assertSee(__('today.all_clear'));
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
            ->assertSee('teos-toast-success', false)
            ->assertSee('Not saved.')
            ->assertSee('teos-toast-danger', false)
            ->assertSee('data-teos-toast-sticky', false);
    }

    public function test_health_check_is_plain_text(): void
    {
        $this->get('/up')
            ->assertOk()
            ->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
            ->assertSeeText('OK');
    }
}
