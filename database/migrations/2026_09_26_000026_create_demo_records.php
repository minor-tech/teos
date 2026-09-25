<?php

// database/migrations/2026_09_26_000026_create_demo_records.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Every row `teos:demo-data` creates (local only), so --remove deletes exactly those rows,
        // including demo rows added to real schools, and nothing else. scope says what the rows were
        // made for ("standalone", "teacher:12", "school:3"), so a second run skips what exists.
        Schema::create('demo_records', function (Blueprint $table) {
            $table->id();
            $table->string('scope', 60)->index();
            $table->string('table_name', 60);
            $table->string('record_id', 40);
            $table->timestamp('created_at');
            $table->unique(['table_name', 'record_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('demo_records');
    }
};
