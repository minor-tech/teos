<?php

// database/migrations/2026_09_28_000044_create_exam_analyses.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The performance tracker: an exam for a class and learning area. AI reads the paper (and marking scheme) into
        // questions with marks and a sub-strand, the teacher confirms them; then the marks per question (or totals
        // only, in the linked assessment). TEOS works out the metrics; AI turns them into plain-language insights from
        // numbers and learner codes only. A teacher record (owner = the class's owner, like assessments).
        // status: extracting | review | ready | failed. Paper photos are deleted once the questions are confirmed,
        // and after 7 days at most.
        Schema::create('exam_analyses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->index()->constrained()->restrictOnDelete();
            $table->foreignId('owner_id')->index()->constrained('users')->restrictOnDelete();
            $table->foreignId('school_class_id')->constrained()->cascadeOnDelete();
            $table->foreignId('learning_area_id')->index()->constrained()->cascadeOnDelete();
            $table->foreignId('assessment_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->string('name', 100);
            $table->date('assessed_on')->index();
            $table->string('status', 20)->default('extracting')->index();
            $table->json('paper_paths')->nullable();
            $table->json('scheme_paths')->nullable();
            $table->timestamp('papers_deleted_at')->nullable();
            $table->json('extracted')->nullable();
            $table->unsignedTinyInteger('threshold_percent')->default(50);
            $table->json('insights')->nullable();
            $table->string('insights_status', 20)->nullable();
            $table->string('error', 255)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['school_class_id', 'learning_area_id']);
        });

        Schema::create('exam_questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_analysis_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->string('number', 20);
            $table->decimal('marks', 6, 2);
            $table->string('text', 300)->nullable();
            $table->foreignId('strand_id')->nullable()->index()->constrained()->nullOnDelete();
            $table->foreignId('sub_strand_id')->nullable()->index()->constrained()->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('exam_question_marks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_question_id')->constrained()->cascadeOnDelete();
            $table->foreignId('learner_id')->index()->constrained()->cascadeOnDelete();
            $table->decimal('mark', 6, 2);
            $table->timestamps();
            $table->unique(['exam_question_id', 'learner_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exam_question_marks');
        Schema::dropIfExists('exam_questions');
        Schema::dropIfExists('exam_analyses');
    }
};
