<?php

// database/migrations/2026_09_27_000035_create_knec_documents.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Official KNEC documents (frameworks, circulars, tools, guidelines), uploaded by the super admin.
        // Not school-owned: every school's teachers see the ones for their grades. The PDF is on the
        // private disk (file_path); these documents hold no learner data.
        Schema::create('knec_documents', function (Blueprint $table) {
            $table->id();
            $table->string('title', 200);
            $table->string('issuer', 100)->default('KNEC');
            $table->string('reference', 100)->nullable();
            $table->date('issued_on')->index();
            $table->string('type', 20)->index();
            $table->string('source_url', 500)->nullable();
            $table->string('file_path', 255);
            $table->string('file_name', 200);
            $table->unsignedInteger('file_size');
            $table->unsignedSmallInteger('pages')->nullable();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index('created_at');
        });

        // The grades a document applies to; none = every grade.
        Schema::create('knec_document_grades', function (Blueprint $table) {
            $table->foreignId('knec_document_id')->constrained()->cascadeOnDelete();
            $table->tinyInteger('grade')->index();
            $table->primary(['knec_document_id', 'grade']);
        });

        // When the teacher last opened the KNEC documents: newer ones get a "New" badge.
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('knec_documents_seen_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('knec_documents_seen_at');
        });

        Schema::dropIfExists('knec_document_grades');
        Schema::dropIfExists('knec_documents');
    }
};
