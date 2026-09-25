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
        $this->assertSame('nvidia', config('teos.ai.provider'), 'NVIDIA is the default provider.');
        $this->assertFalse(config('teos.ai.real_data_allowed'), 'Test mode is on until real data is allowed.');
        $this->assertArrayHasKey('max_output_tokens', config('teos.ai'));

        foreach (['nvidia', 'gemini', 'anthropic'] as $provider) {
            foreach (['driver', 'api_key', 'base_url', 'model', 'json', 'images_per_call', 'free', 'prices'] as $key) {
                $this->assertArrayHasKey($key, config('teos.ai.providers.'.$provider), "{$provider}.{$key}");
            }
        }

        $this->assertSame('claude-sonnet-5', config('teos.ai.providers.anthropic.model'));
    }
}
