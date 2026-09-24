<?php

// database/migrations/2026_09_25_000001_create_schools_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('schools', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150)->index();
            $table->string('county', 50)->index();
            $table->string('sub_county', 100)->nullable();
            $table->string('type', 30);
            $table->string('status', 20)->default('teacher_mode')->index();
            $table->string('plan', 20)->default('none')->index();
            $table->string('knec_code', 20)->nullable()->unique();
            $table->timestamps();
            $table->softDeletes()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('schools');
    }
};
