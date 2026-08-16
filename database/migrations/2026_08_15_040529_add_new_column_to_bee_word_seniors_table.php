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
        Schema::table('bee_word_seniors', function (Blueprint $table) {
            $table->string('status')->default('waiting')->nullable()->after('bee_code');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('bee_word_seniors', function (Blueprint $table) {
            $table->dropColumn('status');
        });
    }
};
