<?php

// tests/Fixtures/SchoolNote.php

namespace Tests\Fixtures;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Test-only school-owned model, standing in for real school data until Sprint 0.5.
 *
 * @property int $id
 * @property int $school_id
 * @property string $body
 */
class SchoolNote extends Model
{
    use BelongsToSchool;

    protected $table = 'test_school_notes';

    /** @var list<string> */
    protected $fillable = ['body'];

    public static function createTable(): void
    {
        Schema::create('test_school_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained();
            $table->string('body');
            $table->timestamps();
        });
    }
}
