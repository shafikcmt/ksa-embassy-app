<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Video tutorials the Super Admin adds, and where each one is shown. Additive: a new table. */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('tutorials')) {
            return;
        }
        Schema::create('tutorials', function (Blueprint $table) {
            $table->id();
            $table->string('title', 150);
            $table->string('description', 500)->nullable();
            $table->string('video_url', 500);
            $table->json('placements')->nullable(); // keys of Tutorial::PLACEMENTS
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tutorials');
    }
};
