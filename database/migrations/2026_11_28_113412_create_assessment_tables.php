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
            $table->string('title');
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('assessment_questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assessment_id')->constrained()->cascadeOnDelete();
            $table->enum('type', ['listening', 'speaking']);
            $table->unsignedInteger('order_num')->default(1);
            $table->text('prompt'); // Pertanyaan listening atau teks bacaan speaking
            $table->string('audio_path')->nullable(); // File MP3 untuk listening
            $table->json('options')->nullable(); // ["A" => "...", "B" => "...", ...]
            $table->string('correct_option', 5)->nullable(); // "A", "B", "C", atau "D"
            $table->unsignedTinyInteger('max_attempts')->default(3); // Batas 3x putar / 3x rekam
            $table->unsignedTinyInteger('max_duration_seconds')->default(30); // Batas 30 detik speaking
            $table->timestamps();
        });

        Schema::create('assessment_submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('assessment_question_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('attempts_used')->default(0); // Counter putar / rekam
            $table->string('selected_option', 5)->nullable(); // Jawaban listening
            $table->string('recording_path')->nullable(); // File rekaman speaking
            $table->unsignedTinyInteger('score')->nullable(); // Skor 0-100
            $table->text('teacher_feedback')->nullable(); // Catatan guru
            $table->timestamp('submitted_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'assessment_question_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('assessment_submissions');
        Schema::dropIfExists('assessment_questions');
        Schema::dropIfExists('assessments');
    }
};
