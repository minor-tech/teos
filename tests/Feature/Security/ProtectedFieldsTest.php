<?php

// tests/Feature/Security/ProtectedFieldsTest.php

namespace Tests\Feature\Security;

use App\Models\School;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use ReflectionClass;
use Symfony\Component\Finder\Finder;
use Tests\TestCase;

/**
 * No model may make school, role, plan, status or account flags mass-assignable.
 * Covers every model in app/Models automatically, including future ones.
 */
class ProtectedFieldsTest extends TestCase
{
    /** Fields a request must never be able to set. */
    private const PROTECTED_FIELDS = [
        'school_id',
        'created_by',
        'merged_into_id',
        'is_personal',
        'status',
        'plan',
        'is_active',
        'awaiting_approval',
        'must_change_password',
        'roles',
        'permissions',
    ];

    /**
     * @return list<class-string<Model>>
     */
    private function models(): array
    {
        $models = [];

        foreach (Finder::create()->files()->in(app_path('Models'))->name('*.php') as $file) {
            $class = 'App\\Models\\'.Str::of($file->getRelativePathname())->replace(['/', '\\'], '\\')->beforeLast('.php');

            if (class_exists($class) && is_subclass_of($class, Model::class) && ! (new ReflectionClass($class))->isAbstract()) {
                $models[] = $class;
            }
        }

        return $models;
    }

    public function test_it_finds_the_models(): void
    {
        $this->assertContains(User::class, $this->models());
        $this->assertContains(School::class, $this->models());
    }

    public function test_no_model_lets_a_request_set_protected_fields(): void
    {
        $problems = [];

        foreach ($this->models() as $class) {
            $model = new $class;

            if ($model->getFillable() === [] && $model->getGuarded() === []) {
                $problems[] = "[{$class}] has no \$fillable and nothing guarded, so every field is mass-assignable.";

                continue;
            }

            foreach (self::PROTECTED_FIELDS as $field) {
                if ($model->isFillable($field)) {
                    $problems[] = "[{$class}] lets a request set [{$field}]. Remove it from \$fillable and set it with forceFill() inside an action.";
                }
            }
        }

        $this->assertSame([], $problems, implode("\n", $problems));
    }
}
