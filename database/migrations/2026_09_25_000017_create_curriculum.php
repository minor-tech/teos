<?php

// database/migrations/2026_09_25_000017_create_curriculum.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The national Junior School curriculum, loaded from Kelvoh's source with teos:import-curriculum.
        // Not school-owned: every school and teacher uses the same list.
        Schema::create('learning_areas', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('grade')->index();
            $table->string('name', 100);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
            $table->unique(['grade', 'name']);
        });

        // Numbers are text as KICD writes them ("1.0" for a strand, "1.1" for a sub-strand).
        Schema::create('strands', function (Blueprint $table) {
            $table->id();
            $table->foreignId('learning_area_id')->constrained()->cascadeOnDelete();
            $table->string('number', 10);
            $table->string('name', 150);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
            $table->unique(['learning_area_id', 'number']);
        });

        Schema::create('sub_strands', function (Blueprint $table) {
            $table->id();
            $table->foreignId('strand_id')->constrained()->cascadeOnDelete();
            $table->string('number', 10);
            $table->string('name', 150);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
            $table->unique(['strand_id', 'number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sub_strands');
        Schema::dropIfExists('strands');
        Schema::dropIfExists('learning_areas');
    }
};
