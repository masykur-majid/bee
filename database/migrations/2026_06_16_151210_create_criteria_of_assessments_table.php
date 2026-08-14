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
        Schema::create('criteria_of_assessments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('task_id')
                ->nullable()
                ->constrained()
                ->nullOnDelete(); // null = universal criteria
            $table->string('criterion');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('criteria_of_assessments');
    }
};
