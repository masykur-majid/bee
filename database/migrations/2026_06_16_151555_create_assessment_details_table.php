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
        Schema::create('assessment_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assessment_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('criteria_id')->nullable();
            $table->foreign('criteria_id')
                  ->references('id')
                  ->on('criteria')
                  ->onDelete('cascade');
            $table->boolean('is_checked')->default(false);
            $table->text('notes');
            $table->timestamps();

            $table->unique(['assessment_id', 'criteria_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('assessment_details');
    }
};
