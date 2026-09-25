<?php

// database/migrations/2026_09_25_000024_create_attendance.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One daily register per class per school day. owner_id follows the class's owner, so a
        // teacher's own class takes its registers along when the teacher changes school.
        Schema::create('attendance_registers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->foreignId('owner_id')->index()->constrained('users')->restrictOnDelete();
            $table->foreignId('school_class_id')->constrained()->restrictOnDelete();
            $table->date('date');
            $table->foreignId('marked_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('marked_at');
            $table->foreignId('updated_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->unique(['school_class_id', 'date']);
            $table->index(['school_id', 'date']);
        });

        // Every learner's status in a register (present, absent, late, excused).
        Schema::create('attendance_marks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('attendance_register_id')->constrained()->cascadeOnDelete();
            $table->foreignId('learner_id')->index()->constrained()->restrictOnDelete();
            $table->string('status', 10);
            $table->unique(['attendance_register_id', 'learner_id']);
        });

        // Who changed a mark after the register was first saved, and when.
        Schema::create('attendance_changes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('attendance_register_id')->index()->constrained()->cascadeOnDelete();
            $table->foreignId('learner_id')->constrained()->restrictOnDelete();
            $table->string('from_status', 10)->nullable();
            $table->string('to_status', 10);
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->timestamp('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_changes');
        Schema::dropIfExists('attendance_marks');
        Schema::dropIfExists('attendance_registers');
    }
};
