<?php

// app/Support/Demo/DemoTracker.php

namespace App\Support\Demo;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Remembers every row the demo data command creates (demo_records), and removes exactly those
 * rows again, newest first so children go before their parents. Local only.
 */
final class DemoTracker
{
    /** Tables whose rows name a file on the private disk, and the column that holds its path. */
    private const FILE_COLUMNS = ['knec_documents' => 'file_path', 'sba_evidence' => 'path'];

    private string $scope = 'standalone';

    public function scope(string $scope): void
    {
        $this->scope = $scope;
    }

    public function hasScope(string $scope): bool
    {
        return DB::table('demo_records')->where('scope', $scope)->exists();
    }

    /**
     * Records a created model (or a row by table and id) as demo data and returns it.
     *
     * @template T of Model
     *
     * @param  T|string  $record
     * @return T|string
     */
    public function add(Model|string $record, int|string|null $id = null): Model|string
    {
        [$table, $key] = $record instanceof Model ? [$record->getTable(), $record->getKey()] : [$record, $id];

        DB::table('demo_records')->insertOrIgnore([
            'scope' => $this->scope,
            'table_name' => $table,
            'record_id' => (string) $key,
            'created_at' => now(),
        ]);

        return $record;
    }

    /**
     * @param  list<int|string>  $ids
     */
    public function addMany(string $table, array $ids): void
    {
        foreach (array_chunk($ids, 500) as $chunk) {
            DB::table('demo_records')->insertOrIgnore(array_map(fn ($id) => [
                'scope' => $this->scope,
                'table_name' => $table,
                'record_id' => (string) $id,
                'created_at' => now(),
            ], $chunk));
        }
    }

    public function isDemo(string $table, int|string $id): bool
    {
        return DB::table('demo_records')->where('table_name', $table)->where('record_id', (string) $id)->exists();
    }

    /**
     * @return list<string>
     */
    public function ids(string $table): array
    {
        return DB::table('demo_records')->where('table_name', $table)->pluck('record_id')->all();
    }

    /**
     * Deletes every demo row, newest first. Rows that the user's own data now depends on are kept
     * (and counted) rather than breaking that data.
     *
     * @return array{deleted: int, kept: int}
     */
    public function removeAll(): array
    {
        $deleted = 0;
        $kept = 0;

        $userIds = $this->ids('users');
        $learnerIds = $this->ids('learners');
        $schoolIds = $this->ids('schools');

        // Rows TEOS writes by itself about demo people and schools: logs, roles, terms accepted,
        // the user's own marks or changes about a demo learner.
        foreach (array_chunk($learnerIds, 500) as $chunk) {
            DB::table('attendance_changes')->whereIn('learner_id', $chunk)->delete();
            DB::table('attendance_marks')->whereIn('learner_id', $chunk)->delete();
            DB::table('assessment_marks')->whereIn('learner_id', $chunk)->delete();
            DB::table('assessment_levels')->whereIn('learner_id', $chunk)->delete();
            DB::table('assessment_criterion_levels')->whereIn('learner_id', $chunk)->delete();
            DB::table('exam_question_marks')->whereIn('learner_id', $chunk)->delete();
        }
        foreach (array_chunk($userIds, 500) as $chunk) {
            DB::table('audit_logs')->whereIn('actor_id', $chunk)->delete(); // the model forbids deletes; demo rows only
            DB::table('model_has_roles')->where('model_type', (new User)->getMorphClass())->whereIn('model_id', $chunk)->delete();
            DB::table('notifications')->where('notifiable_type', (new User)->getMorphClass())->whereIn('notifiable_id', $chunk)->delete();
            DB::table('ai_calls')->whereIn('user_id', $chunk)->delete();
        }
        foreach (array_chunk($schoolIds, 500) as $chunk) {
            DB::table('audit_logs')->whereIn('school_id', $chunk)->delete();
        }

        $records = DB::table('demo_records')->orderByDesc('id')->get(['id', 'table_name', 'record_id']);

        foreach ($records as $record) {
            if (! Schema::hasTable($record->table_name)) {
                continue;
            }

            try {
                // Rows that point at a file on the private disk (KNEC PDFs, evidence photos): the file goes too.
                $fileColumn = self::FILE_COLUMNS[$record->table_name] ?? null;
                $file = $fileColumn !== null ? DB::table($record->table_name)->where('id', $record->record_id)->value($fileColumn) : null;

                $deleted += DB::table($record->table_name)->where('id', $record->record_id)->delete();

                if (is_string($file) && $file !== '') {
                    Storage::disk('local')->delete($file);
                }
                DB::table('demo_records')->where('id', $record->id)->delete();
            } catch (Throwable) {
                $kept++;
            }
        }

        return ['deleted' => $deleted, 'kept' => $kept];
    }
}
