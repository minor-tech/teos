<?php

// tests/Unit/TeosConfigTest.php

namespace Tests\Unit;

use Tests\TestCase;

class TeosConfigTest extends TestCase
{
    public function test_teos_config_has_the_project_limits(): void
    {
        $this->assertSame(25, config('teos.pagination.per_page'));
        $this->assertSame(20, config('teos.search.max_results'));
        $this->assertSame(7, config('teos.scans.max_retention_days'));
    }

    public function test_ai_settings_are_read_from_config(): void
    {
        $this->assertArrayHasKey('api_key', config('teos.ai'));
        $this->assertArrayHasKey('model', config('teos.ai'));
        $this->assertArrayHasKey('max_output_tokens', config('teos.ai'));
    }
}
