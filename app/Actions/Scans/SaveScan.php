<?php

// app/Actions/Scans/SaveScan.php

namespace App\Actions\Scans;

use App\Actions\Assessment\SaveResults;
use App\Actions\Attendance\SaveRegister;
use App\Actions\Learners\ImportLearners;
use App\Enums\ScanKind;
use App\Enums\ScanStatus;
use App\Models\Assessment;
use App\Models\Scan;
use App\Models\SchoolClass;
use App\Models\User;
use App\Support\Attendance\ClassRoll;
use App\Support\Attendance\RegisterMatcher;
use App\Support\Scans\MarkScanReview;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Saves what the teacher confirmed on a scan's review screen, through the same action as typing it
 * in (so the same checks apply), then clears what the AI read: it's no longer needed. Before that,
 * it notes for the accuracy log how many values were read and how many the teacher changed.
 */
class SaveScan
{
    public function __construct(
        private ImportLearners $importLearners,
        private SaveRegister $saveRegister,
        private SaveResults $saveResults,
    ) {}

    /**
     * @param  array<string, mixed>  $input  the reviewed rows
     * @return string the message for the teacher
     *
     * @throws ValidationException
     */
    public function handle(User $actor, Scan $scan, array $input): string
    {
        Gate::forUser($actor)->authorize('update', $scan);

        if ($scan->status !== ScanStatus::Ready) {
            throw ValidationException::withMessages(['rows' => __('scans.not_ready')]);
        }

        $rows = array_values(array_filter((array) ($input['rows'] ?? []), 'is_array'));

        [$message, $read, $corrected] = match ($scan->kind) {
            ScanKind::ClassList => $this->classList($actor, $scan, $input),
            ScanKind::Register => $this->register($actor, $scan, $rows),
            ScanKind::MarkSheet, ScanKind::ScriptCover => $this->marks($actor, $scan, $rows),
        };

        $scan->forceFill([
            'status' => ScanStatus::Saved->value,
            'result' => null,
            'fields_read' => $read,
            'fields_corrected' => $corrected,
        ])->save();

        return $message;
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array{string, int, int}
     */
    private function classList(User $actor, Scan $scan, array $input): array
    {
        // What was read, cell by cell, against what the teacher kept.
        $read = $this->importLearners->draft($scan->result['rows'] ?? []);
        $fields = 0;
        $changed = 0;
        foreach ((array) ($input['rows'] ?? []) as $index => $row) {
            if (! is_array($row) || ! isset($read[(int) $index]) || ! filter_var($row['include'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
                continue;
            }
            foreach (ImportLearners::FIELDS as $field) {
                $fields++;
                $changed += (int) (trim((string) ($row[$field] ?? '')) !== $read[(int) $index]['cells'][$field]);
            }
        }

        $result = $this->importLearners->save($actor, ['class_id' => $scan->contextValue('class_id'), 'rows' => $input['rows'] ?? null], 'scan');

        $message = trans_choice('learners.import.saved', $result['added'], ['count' => $result['added']]);
        if ($result['skipped'] !== []) {
            $message .= ' '.trans_choice('learners.import.saved_skipped', count($result['skipped']), ['count' => count($result['skipped'])]);
        }

        return [$message, $fields, $changed];
    }

    /**
     * The reviewed marks go through the same action as marking the register on screen.
     *
     * @param  list<array<string, mixed>>  $rows  [learner_id, status]
     * @return array{string, int, int}
     */
    private function register(User $actor, Scan $scan, array $rows): array
    {
        $class = SchoolClass::acrossSchools()->where('school_id', $actor->school_id)->find((int) $scan->contextValue('class_id'))
            ?? throw ValidationException::withMessages(['rows' => __('learners.class_invalid')]);

        $marks = [];
        foreach ($rows as $row) {
            if (isset($row['learner_id'], $row['status'])) {
                $marks[(int) $row['learner_id']] = (string) $row['status'];
            }
        }

        $read = [];
        foreach (RegisterMatcher::match(ClassRoll::learners($class), $scan->result['rows'] ?? [])['marks'] as $learnerId => $mark) {
            if (! $mark['doubtful']) {
                $read[$learnerId] = $mark['status']->value;
            }
        }

        $result = $this->saveRegister->handle($actor, $class, Carbon::parse((string) $scan->contextValue('date')), $marks);

        return [
            __('attendance.saved', ['class' => $class->loadMissing('stream')->name, ...$result['counts']]),
            count($read),
            count(array_filter($read, fn (string $status, int $learnerId) => ($marks[$learnerId] ?? $status) !== $status, ARRAY_FILTER_USE_BOTH)),
        ];
    }

    /**
     * Marks from a mark sheet, script covers or a mark list file go through the same action as the
     * marks grid. Its row errors are shown on the review's rows.
     *
     * @param  list<array<string, mixed>>  $rows  [learner_id, mark ("" / number / "ABS")]
     * @return array{string, int, int}
     */
    private function marks(User $actor, Scan $scan, array $rows): array
    {
        $assessment = Assessment::acrossSchools()->where('school_id', $actor->school_id)->find((int) $scan->contextValue('assessment_id'))
            ?? throw ValidationException::withMessages(['rows' => __('assessments.not_marks')]);

        $marks = [];
        $absent = [];
        $rowOf = [];
        foreach ($rows as $index => $row) {
            if (! isset($row['learner_id'])) {
                continue;
            }
            $learnerId = (int) $row['learner_id'];
            $value = MarkScanReview::normalise((string) ($row['mark'] ?? ''));
            $rowOf[$learnerId] = $index;

            if ($value === MarkScanReview::ABSENT) {
                $absent[] = $learnerId;
                $marks[$learnerId] = '';
            } else {
                $marks[$learnerId] = $value;
            }
        }

        $read = MarkScanReview::for($scan, $assessment)['read'];

        try {
            $count = $this->saveResults->marks($actor, $assessment, $marks, $absent);
        } catch (ValidationException $exception) {
            $errors = [];
            foreach ($exception->errors() as $key => $messages) {
                $learnerId = (int) str_replace('marks.', '', $key);
                $errors[isset($rowOf[$learnerId]) ? "rows.{$rowOf[$learnerId]}.mark" : 'rows'] = $messages[0];
            }

            throw ValidationException::withMessages($errors);
        }

        $saved = [];
        foreach ($marks as $learnerId => $value) {
            $saved[$learnerId] = in_array($learnerId, $absent, true) ? MarkScanReview::ABSENT : $value;
        }

        return [
            trans_choice('assessments.marks_saved', $count, ['count' => $count]),
            count($read),
            count(array_filter($read, fn (string $value, int $learnerId) => ($saved[$learnerId] ?? $value) !== $value, ARRAY_FILTER_USE_BOTH)),
        ];
    }
}
