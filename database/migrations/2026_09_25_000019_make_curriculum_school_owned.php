<?php

// database/migrations/2026_09_25_000019_make_curriculum_school_owned.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Curriculum now belongs to a school (teachers add it). school_id null = the optional central
        // list loaded by the super admin with teos:import-curriculum. created_by decides who may edit.
        Schema::table('learning_areas', function (Blueprint $table) {
            $table->foreignId('school_id')->nullable()->after('id')->constrained()->restrictOnDelete();
            $table->foreignId('created_by')->nullable()->after('sort_order')->constrained('users')->nullOnDelete();
            $table->dropUnique(['grade', 'name']);
            $table->unique(['school_id', 'grade', 'name']);
        });

        Schema::table('strands', function (Blueprint $table) {
            $table->foreignId('created_by')->nullable()->after('sort_order')->constrained('users')->nullOnDelete();
        });

        Schema::table('sub_strands', function (Blueprint $table) {
            $table->foreignId('created_by')->nullable()->after('sort_order')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('sub_strands', function (Blueprint $table) {
            $table->dropConstrainedForeignId('created_by');
        });

        Schema::table('strands', function (Blueprint $table) {
            $table->dropConstrainedForeignId('created_by');
        });

        Schema::table('learning_areas', function (Blueprint $table) {
            $table->dropUnique(['school_id', 'grade', 'name']);
            $table->unique(['grade', 'name']);
            $table->dropConstrainedForeignId('created_by');
            $table->dropConstrainedForeignId('school_id');
        });
    }
};
