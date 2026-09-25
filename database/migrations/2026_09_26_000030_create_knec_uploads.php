<?php

// database/migrations/2026_09_26_000030_create_knec_uploads.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // "Uploaded to KNEC": a class + learning area's SBA scores keyed into the KNEC portal, for one
        // deadline (null = no deadline published). owner_id is the class's owner (a teacher record).
        Schema::create('knec_uploads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('owner_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('school_class_id')->constrained()->cascadeOnDelete();
            $table->foreignId('learning_area_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sba_deadline_id')->nullable()->constrained()->nullOnDelete();
            $table->date('uploaded_on');
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            // Named by hand: the default name is longer than MySQL's 64-character limit.
            $table->index(['school_class_id', 'learning_area_id', 'sba_deadline_id'], 'knec_uploads_class_area_deadline_index');
            $table->index(['school_id', 'owner_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('knec_uploads');
    }
};
