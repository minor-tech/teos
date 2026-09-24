<?php

// tests/Feature/DatabaseSetupTest.php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DatabaseSetupTest extends TestCase
{
    public function test_tests_run_on_in_memory_sqlite(): void
    {
        $this->assertSame('sqlite', DB::connection()->getDriverName());
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
    }

    public function test_migrations_run_for_tests_that_use_the_database(): void
    {
        $this->assertTrue(Schema::hasTable('users'));
        $this->assertSame(0, User::query()->count());
    }

    public function test_each_test_starts_with_an_empty_database(): void
    {
        User::factory()->create();

        $this->assertSame(1, User::query()->count());
    }

    public function test_the_database_from_the_previous_test_is_gone(): void
    {
        $this->assertSame(0, User::query()->count());
    }
}
