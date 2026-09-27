<?php

// app/Support/Knec/KnecLibrary.php

namespace App\Support\Knec;

use App\Enums\Grade;
use App\Models\KnecDocument;
use App\Models\User;
use App\Support\TeacherGrades;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * The KNEC documents a teacher sees: those for the grades they teach (or for every grade), newest
 * first; and which of them are new since their last visit.
 */
final class KnecLibrary
{
    /**
     * @return Builder<KnecDocument>
     */
    public static function query(User $user): Builder
    {
        return KnecDocument::query()->forGrades(TeacherGrades::for($user))->orderByDesc('issued_on')->orderByDesc('id');
    }

    public static function canSee(User $user, KnecDocument $document): bool
    {
        return self::query($user)->whereKey($document->id)->exists();
    }

    /**
     * Documents added after this moment are "New". A first visit counts the last few weeks.
     */
    public static function newSince(User $user): Carbon
    {
        return $user->knec_documents_seen_at ?? now()->subDays((int) config('teos.knec.new_days'));
    }

    /**
     * How many documents are new for this teacher (the count on the menu).
     */
    public static function newCount(User $user): int
    {
        return self::query($user)->where('created_at', '>', self::newSince($user))->count();
    }

    /**
     * document id => its grades, for a page of documents in one query.
     *
     * @param  Collection<int, KnecDocument>|iterable<KnecDocument>  $documents
     * @return array<int, list<Grade>>
     */
    public static function grades(iterable $documents): array
    {
        $ids = collect($documents)->map(fn (KnecDocument $document) => $document->id)->all();
        $grades = array_fill_keys($ids, []);

        DB::table('knec_document_grades')->whereIn('knec_document_id', $ids)->get()
            ->groupBy('knec_document_id')
            ->each(function (Collection $rows, int $id) use (&$grades): void {
                $grades[$id] = Grade::list($rows->pluck('grade'));
            });

        return $grades;
    }

    /**
     * "Grades 4, 5" / "All grades".
     *
     * @param  list<Grade>  $grades
     */
    public static function gradeText(array $grades): string
    {
        return $grades === [] ? __('knec.all_grades') : implode(', ', array_map(fn (Grade $grade) => $grade->label(), $grades));
    }
}
