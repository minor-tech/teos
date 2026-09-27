<?php

// database/migrations/2026_09_28_000039_create_forms_engine.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The learner record the official forms need. All optional; sensitive: shown only to the learner's
        // teachers and school admins, never sent to AI. Grades as App\Enums\Grade numbers.
        Schema::table('learners', function (Blueprint $table) {
            $table->string('upi', 30)->nullable()->after('gender')->index();
            $table->date('date_of_birth')->nullable()->after('upi');
            $table->string('birth_certificate_number', 30)->nullable()->after('date_of_birth');
            $table->string('assessment_number', 30)->nullable()->after('birth_certificate_number');
            $table->string('kpsea_index_number', 30)->nullable()->after('assessment_number');
            $table->date('admitted_on')->nullable()->after('kpsea_index_number');
            $table->tinyInteger('admitted_grade')->nullable()->after('admitted_on');
            $table->date('left_on')->nullable()->after('admitted_grade');
            $table->tinyInteger('left_grade')->nullable()->after('left_on');
            $table->string('guardian_name', 120)->nullable()->after('left_grade');
            $table->string('guardian_phone', 20)->nullable()->after('guardian_name');
        });

        // The head of institution printed on certificates and reports.
        Schema::table('schools', function (Blueprint $table) {
            $table->string('head_name', 120)->nullable()->after('knec_code');
        });

        // An official template for one of TEOS's forms (a PDF from docs/templates or uploaded by the super admin),
        // with images of its pages (the print layout), the fields "Detect fields" found, and each field's mapping to
        // TEOS data. active = mapped and used instead of the TEOS layout. Platform-wide, not school-owned.
        Schema::create('form_templates', function (Blueprint $table) {
            $table->id();
            $table->string('form_key', 40)->index();
            $table->string('source', 200);
            $table->date('source_date')->nullable();
            $table->string('file_path', 255)->nullable();
            $table->json('page_images')->nullable();
            $table->json('fields')->nullable();
            $table->string('status', 20)->default('draft')->index();
            $table->string('error', 255)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // A form prepared for a learner (certificate, termly report) or a class (TLAR week). Draft until issued;
        // an issued form is locked; a correction is a new version that supersedes it, with who and why.
        // data holds everything printed: auto values (a snapshot at issue), teacher inputs and AI drafts.
        Schema::create('form_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->index()->constrained()->restrictOnDelete();
            $table->foreignId('owner_id')->index()->constrained('users')->restrictOnDelete();
            $table->string('form_key', 40);
            $table->foreignId('learner_id')->nullable()->index()->constrained()->restrictOnDelete();
            $table->foreignId('school_class_id')->nullable()->index()->constrained()->restrictOnDelete();
            $table->foreignId('term_id')->nullable()->index()->constrained()->nullOnDelete();
            $table->unsignedSmallInteger('year');
            $table->string('status', 20)->index();
            $table->unsignedSmallInteger('version')->default(1);
            $table->string('issue_number', 40)->nullable();
            $table->timestamp('issued_at')->nullable();
            $table->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('prepared_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('supersedes_id')->nullable()->constrained('form_documents')->nullOnDelete();
            $table->string('correction_reason', 255)->nullable();
            $table->json('data');
            $table->timestamps();
            $table->index(['school_id', 'form_key', 'year']);
            $table->index(['school_class_id', 'form_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('form_documents');
        Schema::dropIfExists('form_templates');

        Schema::table('schools', function (Blueprint $table) {
            $table->dropColumn('head_name');
        });

        Schema::table('learners', function (Blueprint $table) {
            $table->dropIndex(['upi']);
            $table->dropColumn(['upi', 'date_of_birth', 'birth_certificate_number', 'assessment_number', 'kpsea_index_number', 'admitted_on', 'admitted_grade', 'left_on', 'left_grade', 'guardian_name', 'guardian_phone']);
        });
    }
};
