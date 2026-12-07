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
        Schema::table('implicit_sections', function (Blueprint $table) {
            // 1. Pastikan kolom title pada assessment_sections mengizinkan nilai NULL
            Schema::table('assessment_sections', function (Blueprint $table) {
                $table->string('title')->nullable()->change();
            });

            // 2. Bungkus semua soal standalone lama (assessment_section_id IS NULL) ke dalam section tanpa judul
            DB::transaction(function () {
                $orphanedQuestions = DB::table('assessment_questions')
                    ->whereNull('assessment_section_id')
                    ->orderBy('assessment_id')
                    ->orderBy('order_num')
                    ->get();

                foreach ($orphanedQuestions as $question) {
                    $nextSectionOrder = (DB::table('assessment_sections')
                        ->where('assessment_id', $question->assessment_id)
                        ->max('order_num') ?? 0) + 1;

                    $sectionId = DB::table('assessment_sections')->insertGetId([
                        'assessment_id' => $question->assessment_id,
                        'title'         => null,
                        'order_num'     => $nextSectionOrder,
                        'created_at'    => now(),
                        'updated_at'    => now(),
                    ]);

                    DB::table('assessment_questions')
                        ->where('id', $question->id)
                        ->update([
                            'assessment_section_id' => $sectionId,
                            'order_num'             => 1,
                            'updated_at'            => now(),
                        ]);
                }
            });
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::transaction(function () {
            $implicitSectionIds = DB::table('assessment_sections')
                ->whereNull('title')
                ->pluck('id');

            if ($implicitSectionIds->isNotEmpty()) {
                DB::table('assessment_questions')
                    ->whereIn('assessment_section_id', $implicitSectionIds)
                    ->update(['assessment_section_id' => null]);

                DB::table('assessment_sections')
                    ->whereIn('id', $implicitSectionIds)
                    ->delete();
            }
        });
    }
};
