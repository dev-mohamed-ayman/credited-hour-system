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
        Schema::table('exams', function (Blueprint $table) {
            $table->unsignedTinyInteger('max_attempts')->default(1)->after('max_violations');
        });

        Schema::table('exam_attempts', function (Blueprint $table) {
            $table->unsignedTinyInteger('attempt_number')->default(1)->after('student_id');
            $table->unique(['exam_id', 'student_id', 'attempt_number']);
        });

        Schema::table('exam_attempts', function (Blueprint $table) {
            $table->dropUnique(['exam_id', 'student_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('exam_attempts', function (Blueprint $table) {
            $table->unique(['exam_id', 'student_id']);
        });

        Schema::table('exam_attempts', function (Blueprint $table) {
            $table->dropUnique(['exam_id', 'student_id', 'attempt_number']);
            $table->dropColumn('attempt_number');
        });

        Schema::table('exams', function (Blueprint $table) {
            $table->dropColumn('max_attempts');
        });
    }
};
