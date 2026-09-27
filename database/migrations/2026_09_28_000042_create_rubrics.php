<?php

// database/migrations/2026_09_28_000042_create_rubrics.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // A school's rubric: criteria (rows) x the 4 KNEC performance levels (columns), a descriptor in every cell.
        // source: starter (TEOS template aligned to the KNEC CBA Framework), custom, or ai (drafted, to review).
        // status: draft until reviewed; only ready rubrics score assessments. School records (shared).
        Schema::create('rubrics', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->index()->constrained()->restrictOnDelete();
            $table->string('name', 120);
            $table->string('task', 500)->nullable();
            $table->string('source', 20);
            $table->string('starter_key', 40)->nullable();
            $table->string('status', 20)->default('ready');
            $table->string('error', 255)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['school_id', 'name']);
        });

        Schema::create('rubric_criteria', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rubric_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->string('name', 150);
            $table->string('competency', 30)->nullable();
            $table->json('descriptors');
            $table->timestamps();
        });

        // An assessment scored with a rubric: a level per learner per criterion.
        Schema::table('assessments', function (Blueprint $table) {
            $table->foreignId('rubric_id')->nullable()->after('out_of')->index()->constrained()->restrictOnDelete();
        });

        Schema::create('assessment_criterion_levels', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assessment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('learner_id')->index()->constrained()->restrictOnDelete();
            $table->foreignId('rubric_criterion_id')->index()->constrained('rubric_criteria')->restrictOnDelete();
            $table->string('level', 2);
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['assessment_id', 'learner_id', 'rubric_criterion_id'], 'criterion_levels_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assessment_criterion_levels');

        Schema::table('assessments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('rubric_id');
        });

        Schema::dropIfExists('rubric_criteria');
        Schema::dropIfExists('rubrics');
    }
};
