<?php

// database/migrations/2026_09_28_000043_create_lesson_notes.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The teacher's lesson notes preferences (summary or detailed, language, examples, activities, questions, length).
        Schema::table('users', function (Blueprint $table) {
            $table->json('lesson_note_preferences')->nullable();
        });

        // Lesson notes a teacher generates with AI from their curriculum (and optional material), then edits.
        // A teacher record, private unless shared with colleagues in the same school. ai_drafted stays true until the
        // teacher saves an edit. Uploaded material (photos, PDFs) stays private and is deleted after 7 days at most.
        Schema::create('lesson_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->index()->constrained()->restrictOnDelete();
            $table->foreignId('owner_id')->index()->constrained('users')->restrictOnDelete();
            $table->foreignId('school_class_id')->nullable()->index()->constrained()->nullOnDelete();
            $table->foreignId('learning_area_id')->nullable()->index()->constrained()->nullOnDelete();
            $table->foreignId('strand_id')->nullable()->index()->constrained()->nullOnDelete();
            $table->foreignId('sub_strand_id')->nullable()->index()->constrained()->nullOnDelete();
            $table->string('topic', 200);
            $table->json('preferences');
            $table->longText('content')->nullable();
            $table->string('status', 20)->default('generating')->index();
            $table->boolean('ai_drafted')->default(true);
            $table->boolean('from_material')->default(false);
            $table->json('material_paths')->nullable();
            $table->json('material_names')->nullable();
            $table->timestamp('materials_deleted_at')->nullable();
            $table->boolean('shared')->default(false);
            $table->string('error', 255)->nullable();
            $table->timestamps();
            $table->index(['school_id', 'shared']);
            $table->index(['owner_id', 'updated_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lesson_notes');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('lesson_note_preferences');
        });
    }
};
