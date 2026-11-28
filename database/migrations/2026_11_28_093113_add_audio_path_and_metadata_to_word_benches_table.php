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
        Schema::table('word_benches', function (Blueprint $table) {
            if (! Schema::hasColumn('word_benches', 'audio_path')) {
                $table->string('audio_path')->nullable()->after('audio_url');
            }
            if (! Schema::hasColumn('word_benches', 'syllables')) {
                $table->string('syllables')->nullable()->after('audio_path');
            }
            if (! Schema::hasColumn('word_benches', 'origin')) {
                $table->text('origin')->nullable()->after('syllables');
            }
            if (! Schema::hasColumn('word_benches', 'example_sentence')) {
                $table->text('example_sentence')->nullable()->after('definition');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('word_benches', function (Blueprint $table) {
            $table->dropColumn(['audio_path', 'syllables', 'origin', 'example_sentence']);
        });
    }
};
