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
        Schema::table('students', function (Blueprint $table) {
            $table->json('notification_preferences')->nullable();
        });

        Schema::table('exams', function (Blueprint $table) {
            $table->timestamp('publish_notified_at')->nullable();
            $table->timestamp('start_reminder_sent_at')->nullable();
            $table->timestamp('closing_reminder_sent_at')->nullable();
            $table->timestamp('results_notified_at')->nullable();
        });

        Schema::table('course_materials', function (Blueprint $table) {
            $table->timestamp('notified_at')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->dropColumn('notification_preferences');
        });

        Schema::table('exams', function (Blueprint $table) {
            $table->dropColumn(['publish_notified_at', 'start_reminder_sent_at', 'closing_reminder_sent_at', 'results_notified_at']);
        });

        Schema::table('course_materials', function (Blueprint $table) {
            $table->dropColumn('notified_at');
        });
    }
};
