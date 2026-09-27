<?php

// database/migrations/2026_09_27_000036_create_sba_schedule_entries.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // KNEC's SBA schedule, one row per tool in a circular's schedule table: the grade or level as
        // written, the TEOS grades it applies to (none for SNE levels), tool type, learning areas (names as
        // KNEC writes them; none = an integrated assessment for the whole class), learner variants, when the
        // tools open and the last date to upload scores, and where it came from (document and page).
        // Replaces sba_deadlines, which stays until Kelvoh confirms and is dropped in a later migration.
        Schema::create('sba_schedule_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('knec_document_id')->nullable()->index()->constrained()->nullOnDelete();
            $table->string('section', 10)->nullable();
            $table->unsignedSmallInteger('page')->nullable();
            $table->string('level_label', 120);
            $table->json('grades');
            $table->string('tool_type', 20)->index();
            $table->json('learning_areas');
            $table->json('learner_variants')->nullable();
            $table->date('opens_on')->index();
            $table->date('upload_by')->index();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sba_schedule_entries');
    }
};
