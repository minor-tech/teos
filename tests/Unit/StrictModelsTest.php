<?php

// tests/Unit/StrictModelsTest.php

namespace Tests\Unit;

use App\Models\User;
use App\Providers\AppServiceProvider;
use Illuminate\Database\Eloquent\MassAssignmentException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\LazyLoadingViolationException;
use Tests\TestCase;

class StrictModelsTest extends TestCase
{
    protected function tearDown(): void
    {
        Model::shouldBeStrict(true);

        parent::tearDown();
    }

    public function test_models_are_strict_outside_production(): void
    {
        $this->assertTrue(Model::preventsLazyLoading());
        $this->assertTrue(Model::preventsSilentlyDiscardingAttributes());
        $this->assertTrue(Model::preventsAccessingMissingAttributes());
    }

    public function test_lazy_loading_throws_so_n_plus_one_queries_are_caught(): void
    {
        User::factory()->count(2)->create();

        $this->expectException(LazyLoadingViolationException::class);

        User::query()->get()->first()->notifications;
    }

    public function test_setting_a_non_fillable_attribute_throws_instead_of_being_ignored(): void
    {
        $this->expectException(MassAssignmentException::class);

        new User(['name' => 'Amina', 'not_fillable' => 'x']);
    }

    public function test_models_are_not_strict_in_production(): void
    {
        $this->app['env'] = 'production';

        (new AppServiceProvider($this->app))->boot();

        $this->assertFalse(Model::preventsLazyLoading());
        $this->assertFalse(Model::preventsSilentlyDiscardingAttributes());
        $this->assertFalse(Model::preventsAccessingMissingAttributes());
    }
}
