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
        Schema::create('assessments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('task_id')->constrained();
            $table->foreignId('semester_id')->constrained();
            $table->date('assessed_date');
            $table->tinyInteger('total_checked')->default(0);
            $table->tinyInteger('total_criteria')->default(0);
            $table->decimal('score', 5, 2)->default(0);
            $table->timestamps();

            $table->unique(['student_id', 'task_id', 'semester_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('assessments');
    }
};
