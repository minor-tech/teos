<?php

// tests/Feature/HomePageTest.php

namespace Tests\Feature;

use Tests\TestCase;

class HomePageTest extends TestCase
{
    public function test_home_page_loads_with_text_from_lang_files(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee(__('home.title'))
            ->assertSee(__('home.tagline'));
    }

    public function test_home_page_requests_nothing_from_an_external_host(): void
    {
        $html = $this->get('/')->getContent();

        $this->assertDoesNotMatchRegularExpression(
            '/(src|href)\s*=\s*["\']?(https?:)?\/\//i',
            $html,
            'The home page links to an external URL; all assets must be bundled locally.'
        );
    }
}
