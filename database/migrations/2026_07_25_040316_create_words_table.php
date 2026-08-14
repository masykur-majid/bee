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
        Schema::create('sb_words', function (Blueprint $table) {
            $table->id();
            $table->string('word')->unique();
            $table->string('ipa_uk')->nullable();
            $table->string('ipa_us')->nullable();
            $table->string('pronunciation')->nullable();
            $table->string('common_meaning');
            $table->enum('level', ['A1', 'A2', 'B1', 'B2', 'C1'])->nullable();
            $table->string('bee_code');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('words');
    }
};
