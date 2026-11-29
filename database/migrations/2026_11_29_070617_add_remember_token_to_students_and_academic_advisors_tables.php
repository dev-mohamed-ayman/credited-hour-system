<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The student and advisor logins offer "remember me", which needs this column.
     */
    public function up(): void
    {
        foreach (['students', 'academic_advisors'] as $table) {
            if (! Schema::hasColumn($table, 'remember_token')) {
                Schema::table($table, function (Blueprint $blueprint) {
                    $blueprint->rememberToken();
                });
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach (['students', 'academic_advisors'] as $table) {
            if (Schema::hasColumn($table, 'remember_token')) {
                Schema::table($table, function (Blueprint $blueprint) {
                    $blueprint->dropColumn('remember_token');
                });
            }
        }
    }
};
