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
       Schema::table('assessments', function (Blueprint $table) {
            $table->dateTime('starts_at')->nullable()->after('title');
            $table->dateTime('ends_at')->nullable()->after('starts_at');
            $table->unsignedInteger('duration_minutes')->default(60)->after('ends_at');
        });

        Schema::create('assessment_class_group', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assessment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('class_group_id')->constrained()->cascadeOnDelete();
            $table->unique(['assessment_id', 'class_group_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('assessment_class_group');

        Schema::table('assessments', function (Blueprint $table) {
            $table->dropColumn(['starts_at', 'ends_at', 'duration_minutes']);
        });
    }
};
