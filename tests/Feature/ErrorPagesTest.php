<?php

// tests/Feature/ErrorPagesTest.php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ErrorPagesTest extends TestCase
{
    public function test_unknown_page_shows_the_friendly_404_page(): void
    {
        $this->get('/this-page-does-not-exist')
            ->assertNotFound()
            ->assertSee(__('errors.404.title'))
            ->assertSee(__('errors.go_home'));
    }

    /**
     * @return array<string, array{int}>
     */
    public static function errorCodes(): array
    {
        return [
            '403' => [403],
            '404' => [404],
            '419' => [419],
            '429' => [429],
            '500' => [500],
        ];
    }

    #[DataProvider('errorCodes')]
    public function test_error_page_renders_with_text_from_lang_files(int $code): void
    {
        $html = view('errors.'.$code)->render();

        $this->assertStringContainsString(e(__("errors.{$code}.title")), $html);
        $this->assertStringContainsString(e(__("errors.{$code}.message")), $html);
        $this->assertNoExternalAssets($html, "errors.{$code}");
    }

    public function test_500_page_does_not_need_a_session(): void
    {
        $this->app->forgetInstance('session');
        $this->app->forgetInstance('session.store');

        $html = view('errors.500')->render();

        $this->assertStringContainsString(e(__('errors.500.title')), $html);
    }
}
