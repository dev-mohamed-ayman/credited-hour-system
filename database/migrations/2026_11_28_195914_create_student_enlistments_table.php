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
        Schema::create('student_enlistments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('status')->nullable();
            $table->string('military_number_year', 10)->nullable();
            $table->string('military_number_center', 20)->nullable();
            $table->string('military_number_serial', 20)->nullable();
            $table->string('recruitment_area')->nullable();
            $table->string('decision_number')->nullable();
            $table->date('decision_date')->nullable();
            $table->date('exemption_expiry_date')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('student_enlistments');
    }
};
