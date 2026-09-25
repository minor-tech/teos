<?php

// database/migrations/2026_09_25_000016_create_learners.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // A learner. owner_id is the teacher who added them (private to them in teacher mode;
        // a school learner in a claimed school). Admission numbers are text: leading zeros are kept.
        Schema::create('learners', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->index()->constrained()->restrictOnDelete();
            $table->foreignId('owner_id')->index()->constrained('users')->restrictOnDelete();
            $table->string('admission_number', 30);
            $table->string('first_name', 60);
            $table->string('middle_name', 60)->nullable();
            $table->string('last_name', 60);
            $table->string('gender', 10);
            $table->string('status', 20)->default('active')->index();
            $table->timestamps();
            $table->unique(['school_id', 'owner_id', 'admission_number'], 'learners_unique_admission_per_owner');
            $table->index(['school_id', 'last_name', 'first_name']);
        });

        // Class history: one class per learner per year.
        Schema::create('learner_classes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('learner_id')->constrained()->cascadeOnDelete();
            $table->foreignId('school_class_id')->index()->constrained()->restrictOnDelete();
            $table->unsignedSmallInteger('year');
            $table->timestamps();
            $table->unique(['learner_id', 'year']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('learner_classes');
        Schema::dropIfExists('learners');
    }
};
