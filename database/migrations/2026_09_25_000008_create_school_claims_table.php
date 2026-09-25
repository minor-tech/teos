<?php

// database/migrations/2026_09_25_000008_create_school_claims_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // A teacher asking to manage their school. Approved or rejected by the super admin (Sprint 0.4).
        Schema::create('school_claims', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->index()->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->index()->constrained()->cascadeOnDelete();
            $table->string('position', 30);
            $table->text('note')->nullable();
            $table->string('status', 20)->default('pending')->index();
            $table->foreignId('decided_by')->nullable()->index()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->text('decision_reason')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('school_claims');
    }
};
