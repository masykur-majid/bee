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
        Schema::create('bee_participants', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->foreignId('student_id')->constrained();
            $table->string('nickname')->nullable();
            $table->year('edition_year')->index();
            $table->integer('stage_number')->nullable();
            $table->integer('score')->default(0);
            $table->string('stage_status')->default('waiting')->index();
            $table->timestamps();

            $table->unique(['student_id', 'edition_year']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bee_participants');
    }
};
