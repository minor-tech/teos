<?php

// tests/Fixtures/SchoolSetting.php

namespace Tests\Fixtures;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Test-only shared school setting (like grades or streams): no owner, so the whole school sees it,
 * even in teacher mode.
 *
 * @property int $id
 * @property int $school_id
 * @property string $name
 */
class SchoolSetting extends Model
{
    use BelongsToSchool;

    protected $table = 'test_school_settings';

    /** @var list<string> */
    protected $fillable = ['name'];

    public function ownerColumn(): ?string
    {
        return null;
    }

    public static function createTable(): void
    {
        Schema::create('test_school_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained();
            $table->string('name');
            $table->timestamps();
        });
    }
}
