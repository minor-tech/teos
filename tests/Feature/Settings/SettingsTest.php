<?php

// tests/Feature/Settings/SettingsTest.php

namespace Tests\Feature\Settings;

use App\Support\Appearance;
use Tests\TestCase;

class SettingsTest extends TestCase
{
    public function test_guests_are_sent_to_sign_in(): void
    {
        $this->get('/settings')->assertRedirect(route('login'));
    }

    public function test_settings_show_the_theme_choices(): void
    {
        $this->signIn();

        $this->get('/settings')
            ->assertOk()
            ->assertSee(__('settings.themes.light'))
            ->assertSee(__('settings.themes.dark'))
            ->assertSee('data-teos-theme-choice', false)
            ->assertSee(__('settings.effects'));
    }

    public function test_without_javascript_the_choice_is_stored_as_a_cookie(): void
    {
        $this->signIn();

        $this->get('/settings?theme=dark&effects=off')
            ->assertRedirect(route('settings'))
            ->assertPlainCookie(Appearance::THEME_COOKIE, 'dark')
            ->assertPlainCookie(Appearance::EFFECTS_COOKIE, 'off');
    }

    public function test_an_unknown_theme_is_ignored(): void
    {
        $this->signIn();

        $this->get('/settings?theme=purple')
            ->assertRedirect(route('settings'))
            ->assertCookieMissing(Appearance::THEME_COOKIE);
    }

    public function test_dark_is_on_the_page_from_the_first_paint_when_chosen(): void
    {
        $this->signIn();

        $this->withUnencryptedCookie(Appearance::THEME_COOKIE, 'dark')
            ->get('/settings')
            ->assertSee('data-theme="dark"', false)
            ->assertSee('<meta name="color-scheme" content="dark">', false);
    }

    public function test_light_is_the_default_and_the_phones_dark_setting_is_not_followed(): void
    {
        $this->signIn();

        $this->get('/settings')
            ->assertDontSee('data-theme="', false)
            ->assertSee('<meta name="color-scheme" content="light">', false);

        $this->withUnencryptedCookie(Appearance::THEME_COOKIE, 'light')
            ->get('/settings')
            ->assertDontSee('data-theme="', false);
    }
}
