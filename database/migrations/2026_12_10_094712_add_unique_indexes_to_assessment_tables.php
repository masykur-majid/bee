<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('assessment_submissions', function (Blueprint $table) {
            $table->unique(['user_id', 'assessment_question_id'], 'submissions_user_question_unique');
        });

        Schema::table('assessment_completions', function (Blueprint $table) {
            $table->unique(['assessment_id', 'user_id'], 'completions_assessment_user_unique');
        });
    }

    public function down(): void
    {
        Schema::table('assessment_submissions', function (Blueprint $table) {
            $table->dropUnique('submissions_user_question_unique');
        });

        Schema::table('assessment_completions', function (Blueprint $table) {
            $table->dropUnique('completions_assessment_user_unique');
        });
    }
};
