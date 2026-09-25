<?php

// database/migrations/2026_09_25_000007_create_legal_acceptances_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Which version of the terms and privacy notice each user accepted, and when.
        Schema::create('legal_acceptances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->index()->constrained()->cascadeOnDelete();
            $table->string('document', 20);
            $table->string('version', 20);
            $table->timestamp('accepted_at');
            $table->string('ip_address', 45)->nullable();
            $table->unique(['user_id', 'document', 'version']);
        });

        // Accepted at signup step 1; copied to legal_acceptances when the account is created.
        Schema::table('pending_signups', function (Blueprint $table) {
            $table->string('terms_version', 20)->nullable()->after('password');
            $table->string('privacy_version', 20)->nullable()->after('terms_version');
            $table->timestamp('legal_accepted_at')->nullable()->after('privacy_version');
        });
    }

    public function down(): void
    {
        Schema::table('pending_signups', function (Blueprint $table) {
            $table->dropColumn(['terms_version', 'privacy_version', 'legal_accepted_at']);
        });

        Schema::dropIfExists('legal_acceptances');
    }
};
