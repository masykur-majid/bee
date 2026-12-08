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
        Schema::table('assessments', function (Blueprint $table) {
            // 1. Ubah tipe kolom ke BIGINT secara aman di PostgreSQL
            // Jika isi lama bukan angka valid (misal teks nama mapel), otomatis diubah jadi NULL
            DB::statement("
                ALTER TABLE assessments
                ALTER COLUMN school_subject TYPE BIGINT
                USING (
                    CASE
                        WHEN NULLIF(TRIM(school_subject::text), '') ~ '^[0-9]+$'
                        THEN TRIM(school_subject::text)::bigint
                        ELSE NULL
                    END
                )
            ");
           

            // 2. Add the foreign key constraint
            $table->foreign('school_subject')
                ->references('id')
                ->on('subjects')
                ->nullOnDelete(); // or ->nullOnDelete() / ->restrictOnDelete()
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('assessments', function (Blueprint $table) {
            $table->dropForeign(['school_subject']);
        });
    }
};
