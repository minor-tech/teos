<?php

// database/migrations/2026_09_28_000040_create_tlar_entries.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Whether the school keeps the TLAR's class-secretary columns in TEOS (a weekly screen) or on paper.
        Schema::table('schools', function (Blueprint $table) {
            $table->boolean('tlar_entries_enabled')->default(false)->after('head_name');
        });

        // One timetabled lesson's TLAR entry: taught or not, time in and out, assignment given. owner_id follows
        // the class's owner (a teacher record).
        Schema::create('tlar_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->index()->constrained()->restrictOnDelete();
            $table->foreignId('owner_id')->index()->constrained('users')->restrictOnDelete();
            $table->foreignId('school_class_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->unsignedTinyInteger('lesson');
            $table->boolean('taught')->nullable();
            $table->string('time_in', 5)->nullable();
            $table->string('time_out', 5)->nullable();
            $table->boolean('assignment_given')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['school_class_id', 'date', 'lesson']);
            $table->index(['school_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tlar_entries');

        Schema::table('schools', function (Blueprint $table) {
            $table->dropColumn('tlar_entries_enabled');
        });
    }
};
