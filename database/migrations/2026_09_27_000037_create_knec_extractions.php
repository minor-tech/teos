<?php

// database/migrations/2026_09_27_000037_create_knec_extractions.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // "Extract SBA schedule" on a circular: the AI's reading of the schedule table, waiting for the super
        // admin's review. source "pdf" sends the document itself; "photos" sends page photos (kept only until
        // read, like scans). Nothing becomes a schedule entry until the super admin saves the review.
        Schema::create('knec_extractions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('knec_document_id')->index()->constrained()->cascadeOnDelete();
            $table->string('status', 20)->index();
            $table->string('source', 10);
            $table->unsignedSmallInteger('first_page')->nullable();
            $table->json('images')->nullable();
            $table->json('result')->nullable();
            $table->string('error', 255)->nullable();
            $table->string('provider', 20)->nullable();
            $table->string('model', 60)->nullable();
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('read_at')->nullable();
            $table->timestamp('saved_at')->nullable();
            $table->timestamp('images_deleted_at')->nullable();
            $table->timestamps();
        });

        // A school's answer to "which of your learning areas is KNEC's <name>?" for one grade, given once by
        // a teacher and remembered for the whole school. learning_area_id null = "we don't teach it".
        Schema::create('learning_area_links', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->index()->constrained()->cascadeOnDelete();
            $table->tinyInteger('grade');
            $table->string('name_key', 120);
            $table->foreignId('learning_area_id')->nullable()->index()->constrained()->cascadeOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['school_id', 'grade', 'name_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('learning_area_links');
        Schema::dropIfExists('knec_extractions');
    }
};
