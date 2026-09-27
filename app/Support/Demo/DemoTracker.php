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

    /** Marks a completed step in demo_records (see markDone). */
    private const DONE = '_done';

    /** Rows a step had to have to count as complete in demo data made before completion marks. */
    private const LEGACY_COMPLETE = 15;

    /** Never swept as "demo activity": the people and schools themselves, and permissions. */
    private const NEVER_SWEPT = ['users', 'schools', 'model_has_roles', 'model_has_permissions'];

    private string $scope = 'standalone';

    /** @var array<string, array<string, string>>|null */
    private ?array $foreignKeys = null;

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
     * A step of the demo is complete (the standalone schools, one teacher's records, the KNEC documents). Until
     * it is, the next run builds it (again), reusing whatever is left of it.
     */
    public function markDone(string $key): void
    {
        DB::table('demo_records')->insertOrIgnore([
            'scope' => 'done', 'table_name' => self::DONE, 'record_id' => $key, 'created_at' => now(),
        ]);
    }

    public function isDone(string $key): bool
    {
        if (DB::table('demo_records')->where('table_name', self::DONE)->exists()) {
            return DB::table('demo_records')->where('table_name', self::DONE)->where('record_id', $key)->exists();
        }

        // Demo data made before completion marks: a step with a real amount of rows counts as complete.
        return DB::table('demo_records')->where('scope', $key)->count() >= self::LEGACY_COMPLETE;
    }

    /**
     * Deletes every demo row, newest first. First the rows TEOS and the demo teachers wrote while the demo was
     * used (sign-ins, terms accepted, Today's numbers, registers they marked...): rows in a demo school or about a
     * demo teacher that no real user made. Rows a real user made are never touched: a demo row they use is kept,
     * and reported with the rows that use it.
     *
     * @return array{deleted: int, kept: int, details: list<array{record: string, label: string, used_by: list<string>}>}
     */
    public function removeAll(): array
    {
        $deleted = 0;

        $userIds = array_map('intval', $this->ids('users'));
        $learnerIds = $this->ids('learners');
        $schoolIds = array_map('intval', $this->ids('schools'));

        foreach (array_chunk($learnerIds, 500) as $chunk) {
            DB::table('attendance_changes')->whereIn('learner_id', $chunk)->delete();
            DB::table('attendance_marks')->whereIn('learner_id', $chunk)->delete();
            DB::table('assessment_marks')->whereIn('learner_id', $chunk)->delete();
            DB::table('assessment_levels')->whereIn('learner_id', $chunk)->delete();
            DB::table('assessment_criterion_levels')->whereIn('learner_id', $chunk)->delete();
            DB::table('exam_question_marks')->whereIn('learner_id', $chunk)->delete();
        }
        foreach (array_chunk($userIds, 500) as $chunk) {
            DB::table('model_has_roles')->where('model_type', (new User)->getMorphClass())->whereIn('model_id', $chunk)->delete();
            DB::table('notifications')->where('notifiable_type', (new User)->getMorphClass())->whereIn('notifiable_id', $chunk)->delete();
            DB::table('ai_calls')->whereIn('user_id', $chunk)->delete();
        }

        $deleted += $this->removeActivity($schoolIds, $userIds);

        $records = DB::table('demo_records')->where('table_name', '!=', self::DONE)->orderByDesc('id')->get(['id', 'table_name', 'record_id']);
        $kept = [];

        foreach ($records as $record) {
            if (! Schema::hasTable($record->table_name)) {
                DB::table('demo_records')->where('id', $record->id)->delete();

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
                $kept[] = $record;
            }
        }

        // Nothing is complete any more: the next run builds it all again, reusing what was kept.
        DB::table('demo_records')->where('table_name', self::DONE)->delete();

        return ['deleted' => $deleted, 'kept' => count($kept), 'details' => array_map(fn ($record) => $this->describe($record->table_name, (string) $record->record_id), $kept)];
    }

    /**
     * Deletes rows in demo schools, or about demo teachers, that no real user made, over several passes (a row
     * another one still points at goes in a later pass).
     *
     * @param  list<int>  $schoolIds
     * @param  list<int>  $userIds
     */
    private function removeActivity(array $schoolIds, array $userIds): int
    {
        if ($schoolIds === [] && $userIds === []) {
            return 0;
        }

        $tracked = DB::table('demo_records')->get(['table_name', 'record_id'])->groupBy('table_name')->map(fn ($rows) => $rows->pluck('record_id')->all());
        $plans = [];

        foreach ($this->foreignKeys() as $table => $keys) {
            if (in_array($table, self::NEVER_SWEPT, true)) {
                continue;
            }

            $schoolColumns = array_keys(array_filter($keys, fn (string $foreign) => $foreign === 'schools'));
            $userColumns = array_keys(array_filter($keys, fn (string $foreign) => $foreign === 'users'));
            if ($schoolColumns !== [] || $userColumns !== []) {
                $plans[$table] = [$schoolColumns, $userColumns];
            }
        }

        $deleted = 0;
        for ($pass = 0; $pass < 4; $pass++) {
            $before = $deleted;

            foreach ($plans as $table => [$schoolColumns, $userColumns]) {
                $query = DB::table($table)->where(function ($query) use ($schoolColumns, $userColumns, $schoolIds, $userIds): void {
                    foreach ($schoolColumns as $column) {
                        $query->orWhereIn($column, $schoolIds ?: [0]);
                    }
                    foreach ($userColumns as $column) {
                        $query->orWhereIn($column, $userIds ?: [0]);
                    }
                });

                // Made by a real user (a user column naming someone who is not a demo teacher): never touched.
                foreach ($userColumns as $column) {
                    $query->where(fn ($inner) => $inner->whereNull($column)->orWhereIn($column, $userIds ?: [0]));
                }

                if (isset($tracked[$table]) && Schema::hasColumn($table, 'id')) {
                    $query->whereNotIn('id', $tracked[$table]);
                }

                try {
                    $deleted += $query->delete();
                } catch (Throwable) {
                    // Still used by a row that goes in a later pass, or by a real user's row: left as it is.
                }
            }

            if ($deleted === $before) {
                break;
            }
        }

        return $deleted;
    }

    /**
     * A kept demo row, and the rows (not demo) that still point at it.
     *
     * @return array{record: string, label: string, used_by: list<string>}
     */
    private function describe(string $table, string $id): array
    {
        $row = (array) DB::table($table)->where('id', $id)->first();
        $label = (string) ($row['name'] ?? $row['title'] ?? $row['phone'] ?? $row['admission_number'] ?? '');
        $usedBy = [];

        foreach ($this->foreignKeys() as $other => $keys) {
            foreach ($keys as $column => $foreign) {
                if ($foreign !== $table) {
                    continue;
                }

                foreach (DB::table($other)->where($column, $id)->limit(20)->get() as $using) {
                    $usingId = $using->id ?? null;
                    if ($usingId !== null && $this->isDemo($other, $usingId)) {
                        continue;
                    }
                    $usedBy[] = $other.($usingId !== null ? '#'.$usingId : '').' ('.$column.')';
                }
            }
        }

        return ['record' => $table.'#'.$id, 'label' => $label, 'used_by' => array_values(array_unique($usedBy))];
    }

    /**
     * Every table's single-column foreign keys: table => column => the table it points at.
     *
     * @return array<string, array<string, string>>
     */
    private function foreignKeys(): array
    {
        return $this->foreignKeys ??= collect(Schema::getTables())
            ->pluck('name')
            ->reject(fn (string $table) => in_array($table, ['demo_records', 'migrations'], true))
            ->mapWithKeys(fn (string $table) => [$table => collect(Schema::getForeignKeys($table))
                ->filter(fn (array $key) => count($key['columns']) === 1)
                ->mapWithKeys(fn (array $key) => [$key['columns'][0] => $key['foreign_table']])
                ->all()])
            ->filter()
            ->all();
    }
}
