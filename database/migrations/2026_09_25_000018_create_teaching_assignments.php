<?php

// database/migrations/2026_09_25_000018_create_teaching_assignments.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Who teaches which learning area in which class. owner_id follows the class's owner, so an
        // assignment moves with a teacher's own classes; in a claimed school it is a school record.
        Schema::create('teaching_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->index()->constrained()->restrictOnDelete();
            $table->foreignId('owner_id')->index()->constrained('users')->restrictOnDelete();
            $table->foreignId('teacher_id')->index()->constrained('users')->restrictOnDelete();
            $table->foreignId('school_class_id')->constrained()->cascadeOnDelete();
            $table->foreignId('learning_area_id')->index()->constrained()->restrictOnDelete();
            $table->timestamps();
            // One teacher per learning area per class.
            $table->unique(['school_class_id', 'learning_area_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('teaching_assignments');
    }
};
