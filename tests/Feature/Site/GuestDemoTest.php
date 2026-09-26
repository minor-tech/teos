<?php

// tests/Feature/Site/GuestDemoTest.php

namespace Tests\Feature\Site;

use App\Support\Site\GuestDemo;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * "Try the demo" shows fixed sample data and can never write anything.
 */
class GuestDemoTest extends TestCase
{
    /** @var list<string> */
    private const PAGES = ['/demo', '/demo/attendance', '/demo/rubric', '/demo/progress', '/demo/rubric?sub=3'];

    public function test_every_demo_page_opens_without_an_account_and_shows_the_banner(): void
    {
        foreach (self::PAGES as $page) {
            $this->get($page)
                ->assertOk()
                ->assertSee(__('site.demo.banner'))
                ->assertSee(route('signup'), false)
                ->assertHeader('Cache-Control', 'max-age=3600, public');
        }
    }

    public function test_demo_pages_show_the_sample_data(): void
    {
        $this->get('/demo')->assertSee(GuestDemo::TEACHER)->assertSee(GuestDemo::SCHOOL);
        $this->get('/demo/attendance')->assertSee('Esther Akinyi')->assertSee(__('site.demo.save_register'));
        $this->get('/demo/rubric')->assertSee('Separating mixtures')->assertSee('EE');
        $this->get('/demo/progress')->assertSee('Esther Akinyi')->assertSee(__('site.demo.levels_title'));
    }

    public function test_nothing_on_the_demo_pages_can_send_data(): void
    {
        foreach (self::PAGES as $page) {
            $html = (string) $this->get($page)->getContent();

            $this->assertDoesNotMatchRegularExpression('/<form[^>]*method="post"/i', $html, "{$page} has a form that posts.");
            $this->assertStringNotContainsString('data-teos-safe-form', $html, "{$page} has a saving form.");
            $this->assertStringNotContainsString('name="_token"', $html, "{$page} has a form token.");
        }

        // Where the real screen saves, the demo offers sign-up instead.
        foreach (['/demo', '/demo/attendance', '/demo/rubric'] as $page) {
            $this->get($page)->assertSee('data-teos-sheet-open="teos-demo-signup"', false);
        }
    }

    public function test_the_demo_never_touches_the_database(): void
    {
        $writes = [];
        DB::listen(function ($query) use (&$writes) {
            if (preg_match('/^\s*(insert|update|delete|replace)/i', $query->sql)) {
                $writes[] = $query->sql;
            }
        });

        foreach (self::PAGES as $page) {
            $this->get($page)->assertOk();
        }

        // Sessions may be stored in the database in production; the demo itself writes nothing else.
        $this->assertSame([], array_values(array_filter($writes, fn (string $sql) => ! str_contains($sql, 'sessions'))));
    }

    public function test_signed_in_teachers_can_open_the_demo_too(): void
    {
        $this->signIn();

        $this->get('/demo/attendance')->assertOk()->assertSee(__('site.demo.banner'));
    }
}
