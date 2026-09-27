<?php

// app/Console/Commands/AttendanceBooks.php

namespace App\Console\Commands;

use App\Models\AttendanceBook;
use App\Models\AttendanceRegister;
use App\Models\SchoolClass;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * One-off step after the attendance_books migration: every old daily register (one per class per day) becomes a
 * day of that class's Class register, kept by its class teacher. Marks and the change history stay as they are.
 * Safe to run again: it only touches days that have no register yet, and makes each Class register once.
 *   --check  only count what would move, change nothing.
 */
#[Signature('teos:attendance-books {--check : Count the old days without a register, change nothing}')]
#[Description('Move the old daily class registers into each class\'s Class register (run once after migrating)')]
class AttendanceBooks extends Command
{
    public function handle(): int
    {
        $waiting = AttendanceRegister::acrossSchools()->whereNull('attendance_book_id');
        $days = (clone $waiting)->count();
        $classes = (clone $waiting)->distinct()->count('school_class_id');

        $this->components->info("Old days without a register: {$days}, in {$classes} classes.");

        if ($this->option('check') || $days === 0) {
            return self::SUCCESS;
        }

        $made = 0;
        $moved = 0;

        foreach ((clone $waiting)->distinct()->pluck('school_class_id') as $classId) {
            DB::transaction(function () use ($classId, &$made, &$moved): void {
                $class = SchoolClass::acrossSchools()->lockForUpdate()->findOrFail($classId);
                $book = AttendanceBook::acrossSchools()->where('school_class_id', $class->id)->whereNull('learning_area_id')->first();

                if ($book === null) {
                    $book = (new AttendanceBook)->forceFill([
                        'school_id' => $class->school_id,
                        'owner_id' => $class->owner_id,
                        'school_class_id' => $class->id,
                        'learning_area_id' => null,
                    ]);
                    $book->save();
                    $made++;
                }

                $moved += AttendanceRegister::acrossSchools()
                    ->where('school_class_id', $class->id)
                    ->whereNull('attendance_book_id')
                    ->update(['attendance_book_id' => $book->id]);
            });
        }

        $left = AttendanceRegister::acrossSchools()->whereNull('attendance_book_id')->count();
        $this->components->info("Made {$made} Class registers and moved {$moved} days into them. Days still without a register: {$left}.");

        return $left === 0 ? self::SUCCESS : self::FAILURE;
    }
}
