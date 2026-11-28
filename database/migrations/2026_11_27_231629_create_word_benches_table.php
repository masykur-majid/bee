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
        Schema::create('word_benches', function (Blueprint $table) {
            $table->id();
            $table->string('word');
            $table->string('difficulty')->default('beginner');
            $table->string('part_of_speech')->nullable();
            $table->text('definition')->nullable();
            $table->text('example_sentence')->nullable();
            $table->string('audio_url')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('word_benches');
    }
};
