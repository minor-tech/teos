<?php

// database/migrations/2026_09_28_000045_create_sba_tools.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // A KNEC SBA tool (the assessment document itself, e.g. "Creative Arts Project, Grade 4, 2025"), read from
        // the official document and checked by the super admin. Platform-owned, never invented by TEOS. Its own
        // range table turns a learner's total into a level. completes_by is the date printed on the tool; KNEC's
        // upload deadline stays on the schedule entry it is matched to. warnings: the consistency checks.
        Schema::create('sba_tools', function (Blueprint $table) {
            $table->id();
            $table->foreignId('knec_document_id')->nullable()->index()->constrained()->nullOnDelete();
            $table->foreignId('sba_schedule_entry_id')->nullable()->index()->constrained()->nullOnDelete();
            $table->string('title', 200);
            $table->string('learning_area', 120);
            $table->json('grades');
            $table->unsignedSmallInteger('year')->index();
            $table->string('tool_type', 20);
            $table->date('completes_by')->nullable();
            $table->unsignedSmallInteger('total_marks');
            $table->unsignedTinyInteger('level_scale')->default(4);
            $table->json('guidelines')->nullable();
            $table->json('ranges');
            $table->json('score_sheet')->nullable();
            $table->unsignedSmallInteger('pages')->nullable();
            $table->string('status', 20)->default('draft')->index();
            $table->json('warnings')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->foreignId('published_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // Part I, II, III… with its marks, its own range table if the tool gives one, and instructions to the teacher.
        Schema::create('sba_tool_parts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sba_tool_id')->constrained()->cascadeOnDelete();
            $table->string('number', 10)->nullable();
            $table->string('title', 150);
            $table->unsignedSmallInteger('marks');
            $table->json('ranges')->nullable();
            $table->json('instructions')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        // A task inside a part, as the tool words it: expectation, materials, options with steps, group size.
        Schema::create('sba_tool_tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sba_tool_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sba_tool_part_id')->constrained()->cascadeOnDelete();
            $table->string('number', 10)->nullable();
            $table->string('title', 200);
            $table->unsignedSmallInteger('marks')->nullable();
            $table->text('expectation')->nullable();
            $table->json('materials')->nullable();
            $table->json('options')->nullable();
            $table->string('grouping', 12)->default('individual');
            $table->unsignedTinyInteger('group_min')->nullable();
            $table->unsignedTinyInteger('group_max')->nullable();
            $table->json('instructions')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        // A scoring item, numbered straight through the tool (1–11) like the score sheet's columns. method: bands
        // (a descriptor and mark range per level), checklist (skills worth marks each) or points (a descriptor
        // per point value). bands also holds the level bands a checklist total is read with.
        Schema::create('sba_tool_criteria', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sba_tool_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sba_tool_task_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('number');
            $table->string('name', 200);
            $table->unsignedSmallInteger('max_marks');
            $table->string('method', 12);
            $table->json('bands')->nullable();
            $table->json('items')->nullable();
            $table->unsignedSmallInteger('page')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
            $table->unique(['sba_tool_id', 'number']);
        });

        // An SBA assessment in TEOS run from a published tool.
        Schema::table('assessments', function (Blueprint $table) {
            $table->foreignId('sba_tool_id')->nullable()->after('sba_schedule_entry_id')->index()->constrained()->restrictOnDelete();
        });

        // One learner's score on one criterion. level: the band chosen (bands method). checked: the checklist
        // items observed (their positions). not_done: the learner didn't do it (marks 0, shown that way).
        Schema::create('sba_scores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assessment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('learner_id')->index()->constrained()->restrictOnDelete();
            $table->foreignId('sba_tool_criterion_id')->index()->constrained('sba_tool_criteria')->restrictOnDelete();
            $table->unsignedSmallInteger('marks');
            $table->string('level', 2)->nullable();
            $table->json('checked')->nullable();
            $table->boolean('not_done')->default(false);
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['assessment_id', 'learner_id', 'sba_tool_criterion_id'], 'sba_scores_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sba_scores');

        Schema::table('assessments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('sba_tool_id');
        });

        Schema::dropIfExists('sba_tool_criteria');
        Schema::dropIfExists('sba_tool_tasks');
        Schema::dropIfExists('sba_tool_parts');
        Schema::dropIfExists('sba_tools');
    }
};
