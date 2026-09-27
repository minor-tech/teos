<?php

// database/migrations/2026_09_27_000038_link_sba_to_schedule_entries.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // An SBA assessment in TEOS can be the scores for one KNEC schedule entry (the tracker counts them).
        Schema::table('assessments', function (Blueprint $table) {
            $table->foreignId('sba_schedule_entry_id')->nullable()->after('term_id')->index()->constrained()->nullOnDelete();
        });

        // "Uploaded to KNEC" is now per schedule entry. An integrated assessment is for the whole class, so the
        // learning area may be empty. sba_deadline_id stays until sba_deadlines is dropped (a later migration).
        Schema::table('knec_uploads', function (Blueprint $table) {
            $table->foreignId('sba_schedule_entry_id')->nullable()->after('sba_deadline_id')->constrained()->nullOnDelete();
            $table->index(['school_class_id', 'sba_schedule_entry_id'], 'knec_uploads_class_entry_idx');
        });

        Schema::table('knec_uploads', function (Blueprint $table) {
            $table->unsignedBigInteger('learning_area_id')->nullable()->change();
        });

        // Evidence the circular asks schools to keep (section 10.0): photos of learners' work or scored sheets,
        // on an SBA assessment. Private disk, school-only, never auto-deleted. owner_id follows the assessment's
        // owner (a teacher record that moves with a teacher's own class).
        Schema::create('sba_evidence', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->index()->constrained()->restrictOnDelete();
            $table->foreignId('owner_id')->index()->constrained('users')->restrictOnDelete();
            $table->foreignId('assessment_id')->index()->constrained()->cascadeOnDelete();
            $table->foreignId('learner_id')->nullable()->index()->constrained()->nullOnDelete();
            $table->string('path', 255);
            $table->unsignedInteger('size');
            $table->string('caption', 120)->nullable();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sba_evidence');

        Schema::table('knec_uploads', function (Blueprint $table) {
            $table->dropIndex('knec_uploads_class_entry_idx');
            $table->dropConstrainedForeignId('sba_schedule_entry_id');
        });

        Schema::table('assessments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('sba_schedule_entry_id');
        });
    }
};
