<?php

// database/migrations/2026_09_25_000015_create_streams_and_classes.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Stream names a school uses (East, West, Blue...). Shared by the whole school.
        Schema::create('streams', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->index()->constrained()->cascadeOnDelete();
            $table->string('name', 50);
            $table->timestamps();
            $table->unique(['school_id', 'name']);
        });

        // A class: grade + optional stream + year. owner_id is the teacher who made it
        // (private to them in teacher mode; a school class in a claimed school).
        Schema::create('school_classes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->index()->constrained()->restrictOnDelete();
            $table->foreignId('owner_id')->index()->constrained('users')->restrictOnDelete();
            $table->unsignedSmallInteger('year')->index();
            $table->unsignedTinyInteger('grade');
            $table->foreignId('stream_id')->nullable()->index()->constrained()->nullOnDelete();
            $table->foreignId('class_teacher_id')->nullable()->index()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['school_id', 'owner_id', 'year', 'grade', 'stream_id'], 'school_classes_unique_per_owner');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('school_classes');
        Schema::dropIfExists('streams');
    }
};
