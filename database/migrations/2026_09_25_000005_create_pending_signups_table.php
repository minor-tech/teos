<?php

// database/migrations/2026_09_25_000005_create_pending_signups_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // A signup in progress. It becomes a real user only after the phone is verified
        // and a school is chosen (Batch 2). Expired rows are deleted daily.
        Schema::create('pending_signups', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('name');
            $table->string('phone', 13)->index();
            $table->string('tsc_number', 10)->nullable();
            $table->string('password');
            $table->string('otp_hash')->nullable();
            $table->timestamp('otp_expires_at')->nullable();
            $table->unsignedTinyInteger('otp_attempts')->default(0);
            $table->timestamp('otp_sent_at')->nullable();
            $table->unsignedSmallInteger('otp_sends')->default(0);
            $table->timestamp('phone_verified_at')->nullable();
            $table->timestamp('expires_at')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pending_signups');
    }
};
