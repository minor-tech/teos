<?php

// tests/Fixtures/SchoolNote.php

namespace Tests\Fixtures;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Test-only school-owned model, standing in for real school data until Sprint 0.5.
 * user_id is its owner (a teacher's own record); it can also be registered as a teacher record.
 *
 * @property int $id
 * @property int $school_id
 * @property int|null $user_id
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
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('body');
            $table->timestamps();
        });
    }

    /**
     * A note owned by $userId in $schoolId, created outside any request.
     */
    public static function make(int $schoolId, ?int $userId, string $body): self
    {
        $note = new self(['body' => $body]);
        $note->forceFill(['school_id' => $schoolId, 'user_id' => $userId])->save();

        return $note;
    }
}
