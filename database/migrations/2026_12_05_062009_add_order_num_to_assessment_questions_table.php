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
        Schema::table('assessment_questions', function (Blueprint $table) {
            if (! Schema::hasColumn('assessment_questions', 'order_num')) {
                Schema::table('assessment_questions', function (Blueprint $table) {
                    $table->unsignedInteger('order_num')->default(0)->after('assessment_section_id');
                });
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('assessment_questions', function (Blueprint $table) {
            if (Schema::hasColumn('assessment_questions', 'order_num')) {
                Schema::table('assessment_questions', function (Blueprint $table) {
                    $table->dropColumn('order_num');
                });
            }
        });
    }
};
