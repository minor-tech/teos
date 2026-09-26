<?php

// database/migrations/2026_09_26_000027_create_assessments.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // How marks become levels, and whether positions are shown (App\Support\Assessment\LevelMapping).
        // Null = the SAMPLE mapping in config until the school sets its own.
        Schema::table('schools', function (Blueprint $table) {
            $table->json('assessment_settings')->nullable()->after('school_day');
        });

        // An exam, CAT, SBA task or project for one class and learning area. owner_id follows the
        // class's owner, so a teacher's own class takes its assessments along when they change school.
        Schema::create('assessments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->index()->constrained()->restrictOnDelete();
            $table->foreignId('owner_id')->index()->constrained('users')->restrictOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('school_class_id')->constrained()->restrictOnDelete();
            $table->foreignId('learning_area_id')->index()->constrained()->restrictOnDelete();
            $table->foreignId('term_id')->nullable()->index()->constrained()->nullOnDelete();
            $table->string('name', 100);
            $table->string('type', 10)->index();
            $table->string('scoring', 10);
            $table->unsignedSmallInteger('out_of')->nullable();
            $table->date('assessed_on')->index();
            $table->timestamps();
            $table->index(['school_class_id', 'learning_area_id']);
        });

        // The sub-strands a rubric assessment covers.
        Schema::create('assessment_sub_strands', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assessment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sub_strand_id')->index()->constrained()->restrictOnDelete();
            $table->unique(['assessment_id', 'sub_strand_id']);
        });

        // One mark per learner (marks assessments). Blank mark = not entered yet.
        Schema::create('assessment_marks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assessment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('learner_id')->index()->constrained()->restrictOnDelete();
            $table->decimal('mark', 6, 2)->nullable();
            $table->boolean('absent')->default(false);
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['assessment_id', 'learner_id']);
        });

        // One level (EE, ME, AE, BE) per learner per sub-strand (rubric assessments).
        Schema::create('assessment_levels', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assessment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('learner_id')->index()->constrained()->restrictOnDelete();
            $table->foreignId('sub_strand_id')->index()->constrained()->restrictOnDelete();
            $table->string('level', 2);
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['assessment_id', 'learner_id', 'sub_strand_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assessment_levels');
        Schema::dropIfExists('assessment_marks');
        Schema::dropIfExists('assessment_sub_strands');
        Schema::dropIfExists('assessments');

        Schema::table('schools', function (Blueprint $table) {
            $table->dropColumn('assessment_settings');
        });
    }
};
