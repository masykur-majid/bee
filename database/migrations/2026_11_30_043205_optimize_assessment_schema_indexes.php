<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('assessments', function (Blueprint $table) {
            $table->index(['is_active', 'starts_at', 'ends_at'], 'assessments_active_window_idx');
        });

        Schema::table('assessment_questions', function (Blueprint $table) {
            $table->index(['assessment_id', 'order_num'], 'assessment_questions_assessment_order_idx');
        });

        Schema::table('assessment_completions', function (Blueprint $table) {
            $table->string('status', 255)->default('in_progress')->change();
            $table->index(['user_id', 'status'], 'assessment_completions_user_status_idx');
        });

        Schema::table('assessment_submissions', function (Blueprint $table) {
            $table->index('assessment_question_id', 'assessment_submissions_question_idx');
        });

        Schema::table('assessment_class_group', function (Blueprint $table) {
            $table->index('class_group_id', 'assessment_class_group_class_group_idx');
        });

        Schema::table('students', function (Blueprint $table) {
            // 1 User hanya boleh terhubung ke 1 Student (nullable unique aman di PostgreSQL)
            $table->unique('user_id', 'students_user_id_unique');
            $table->index('class_group_id', 'students_class_group_idx');
        });
    }

    public function down(): void
    {
        Schema::table('assessments', function (Blueprint $table) {
            $table->dropIndex('assessments_active_window_idx');
        });

        Schema::table('assessment_questions', function (Blueprint $table) {
            $table->dropIndex('assessment_questions_assessment_order_idx');
        });

        Schema::table('assessment_completions', function (Blueprint $table) {
            $table->dropIndex('assessment_completions_user_status_idx');
            $table->string('status', 255)->default('completed')->change();
        });

        Schema::table('assessment_submissions', function (Blueprint $table) {
            $table->dropIndex('assessment_submissions_question_idx');
        });

        Schema::table('assessment_class_group', function (Blueprint $table) {
            $table->dropIndex('assessment_class_group_class_group_idx');
        });

        Schema::table('students', function (Blueprint $table) {
            $table->dropUnique('students_user_id_unique');
            $table->dropIndex('students_class_group_idx');
        });
    }
};