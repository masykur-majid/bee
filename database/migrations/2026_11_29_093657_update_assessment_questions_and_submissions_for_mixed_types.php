<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
       if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE assessment_questions DROP CONSTRAINT IF EXISTS assessment_questions_type_check');
        }

        Schema::table('assessment_questions', function (Blueprint $table) {
            $table->string('type', 50)->default('multiple_choice')->change();
            $table->renameColumn('correct_option', 'correct_answer');
            $table->decimal('max_score', 6, 2)->default(0)->after('order_num');
        });

        Schema::table('assessment_questions', function (Blueprint $table) {
            $table->text('correct_answer')->nullable()->change();
        });

        Schema::table('assessment_submissions', function (Blueprint $table) {
            $table->renameColumn('selected_option', 'answer');
        });

        Schema::table('assessment_submissions', function (Blueprint $table) {
            $table->text('answer')->nullable()->change();
            $table->decimal('score', 6, 2)->nullable()->change(); // Ubah dari unsignedTinyInteger agar mendukung desimal
        });

        if (Schema::hasTable('assessment_completions') && ! Schema::hasColumn('assessment_completions', 'final_score')) {
            Schema::table('assessment_completions', function (Blueprint $table) {
                $table->decimal('final_score', 6, 2)->nullable();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
       Schema::table('assessment_questions', function (Blueprint $table) {
            $table->string('correct_answer', 5)->nullable()->change();
            $table->renameColumn('correct_answer', 'correct_option');
            $table->dropColumn('max_score');
        });

        Schema::table('assessment_submissions', function (Blueprint $table) {
            $table->unsignedTinyInteger('score')->nullable()->change();
            $table->string('answer', 5)->nullable()->change();
            $table->renameColumn('answer', 'selected_option');
        });
    }
};
