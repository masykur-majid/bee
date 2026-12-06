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
        // 1. Tabel bagian/materi induk (1 audio listening untuk maksimal 5 soal)
        Schema::create('assessment_sections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assessment_id')->constrained()->cascadeOnDelete();
            $table->string('title')->nullable();
            $table->text('instruction')->nullable();
            $table->text('passage')->nullable();
            $table->string('audio_path')->nullable();
            $table->unsignedSmallInteger('max_plays')->nullable(); // null = tanpa batas putar
            $table->unsignedInteger('order_num')->default(1);
            $table->timestamps();
        });

        // 2. Relasi dari soal ke section (nullable agar soal mandiri tetap berjalan)
        Schema::table('assessment_questions', function (Blueprint $table) {
            $table->foreignId('assessment_section_id')
                ->nullable()
                ->after('assessment_id')
                ->constrained('assessment_sections')
                ->nullOnDelete();
        });

        // 3. Pelacak jumlah putar audio per section di sesi ujian siswa
        Schema::table('assessment_completions', function (Blueprint $table) {
            $table->jsonb('section_plays')->nullable()->after('tab_switches');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
       Schema::table('assessment_completions', function (Blueprint $table) {
            $table->dropColumn('section_plays');
        });

        Schema::table('assessment_questions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('assessment_section_id');
        });

        Schema::dropIfExists('assessment_sections');
    }
};
