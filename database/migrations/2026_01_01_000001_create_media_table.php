<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('media', function (Blueprint $table) {
            $table->id();
            $table->string('title')->unique();
            $table->enum('type', ['anime', 'manga', 'drama', 'light_novel']);
            $table->string('genre');
            $table->integer('year');
            $table->decimal('rating', 3, 1);

            // Kolom spesifik per jenis media (nullable sesuai type).
            $table->unsignedInteger('episodes')->nullable();   // anime, drama
            $table->string('studio')->nullable();              // anime
            $table->unsignedInteger('chapters')->nullable();   // manga
            $table->unsignedInteger('volumes')->nullable();    // light_novel
            $table->string('author')->nullable();              // manga, light_novel
            $table->string('network')->nullable();             // drama
            $table->string('country')->nullable();             // drama
            $table->enum('status', ['ongoing', 'completed', 'hiatus'])->nullable();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('media');
    }
};
