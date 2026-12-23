<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Lectures target the student's section numbers (lecture_schedules.section_numbers), not departments:
 * the department pivot has been unused since then.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('department_lecture_schedule');
    }

    public function down(): void
    {
        Schema::create('department_lecture_schedule', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lecture_schedule_id')->constrained()->cascadeOnDelete();
            $table->foreignId('department_id')->constrained()->cascadeOnDelete();
            $table->unique(['lecture_schedule_id', 'department_id'], 'dls_lecture_schedule_id_department_id_unique');
            $table->timestamps();
        });
    }
};
