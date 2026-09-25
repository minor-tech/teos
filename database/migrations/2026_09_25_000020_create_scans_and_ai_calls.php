<?php

// database/migrations/2026_09_25_000020_create_scans_and_ai_calls.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // A teacher's photos being read by AI (a class list, a paper register...). The photos are
        // deleted once read (7 days at most); what was read waits here for the teacher's review.
        Schema::create('scans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->index()->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->index()->constrained()->restrictOnDelete();
            $table->string('kind', 30);
            $table->string('status', 20)->index();
            $table->json('context')->nullable();
            $table->unsignedTinyInteger('pages');
            $table->json('images')->nullable();
            $table->json('result')->nullable();
            $table->string('error', 255)->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamp('images_deleted_at')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'status']);
            $table->index('created_at');
        });

        // One row per AI call: who, what for, tokens and cost. A platform log, like the audit log.
        Schema::create('ai_calls', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->index()->constrained()->nullOnDelete();
            $table->foreignId('school_id')->nullable()->index()->constrained()->nullOnDelete();
            $table->string('feature', 40)->index();
            $table->string('model', 60);
            $table->string('status', 20);
            $table->unsignedInteger('input_tokens')->default(0);
            $table->unsignedInteger('output_tokens')->default(0);
            // Millionths of a US dollar, so small calls add up exactly.
            $table->unsignedBigInteger('cost_micro_usd')->default(0);
            $table->unsignedInteger('duration_ms')->default(0);
            $table->string('error', 255)->nullable();
            $table->timestamp('created_at')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_calls');
        Schema::dropIfExists('scans');
    }
};
