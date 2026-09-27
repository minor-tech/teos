<?php

// database/migrations/2026_09_27_000033_create_attendance_books.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // A register, like the paper book: one class and one learning area, kept by the teacher who
        // teaches it; learning_area_id null is the class teacher's "Class register" (the daily roll).
        // owner_id follows the class's owner, so a teacher's own class takes its registers along.
        Schema::create('attendance_books', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->foreignId('owner_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('school_class_id')->constrained()->restrictOnDelete();
            $table->foreignId('learning_area_id')->nullable()->constrained()->restrictOnDelete();
            $table->timestamps();
            $table->unique(['school_class_id', 'learning_area_id']);
            $table->index(['school_id', 'owner_id']);
        });

        // Each marked day now belongs to a register. Filled for the old daily registers by the
        // manual step `php artisan teos:attendance-books`; made required in a later migration.
        Schema::table('attendance_registers', function (Blueprint $table) {
            $table->foreignId('attendance_book_id')->nullable()->after('school_class_id')->constrained()->restrictOnDelete();
            // A class now has one day per register, not one per class: keep an index for the class
            // (its foreign key needs one) before the old unique pair goes.
            $table->index(['school_class_id', 'date']);
        });

        Schema::table('attendance_registers', function (Blueprint $table) {
            $table->dropUnique(['school_class_id', 'date']);
            $table->unique(['attendance_book_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::table('attendance_registers', function (Blueprint $table) {
            $table->dropUnique(['attendance_book_id', 'date']);
            $table->unique(['school_class_id', 'date']);
        });

        Schema::table('attendance_registers', function (Blueprint $table) {
            $table->dropIndex(['school_class_id', 'date']);
            $table->dropConstrainedForeignId('attendance_book_id');
        });

        Schema::dropIfExists('attendance_books');
    }
};
