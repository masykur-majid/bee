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
        Schema::create('bee_words', function (Blueprint $table) {
            $table->id();
            $table->string('word')->unique();
            $table->string('ipa_uk')->nullable();
            $table->string('ipa_us')->nullable();
            $table->year('edition_year')->index(); 
            $table->char('bee_code', 1)->index(); 
            $table->string('part_of_speech')->nullable();
            $table->text('definition')->nullable();
            $table->text('example_sentence')->nullable();
            $table->string('audio_url')->nullable();
            $table->boolean('is_used')->default(false)->index(); 
            $table->boolean('is_public_practice')->default(false)->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bee_words');
    }
};
