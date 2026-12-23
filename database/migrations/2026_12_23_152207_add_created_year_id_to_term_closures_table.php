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
        Schema::table('term_closures', function (Blueprint $table) {
            $table->foreignId('created_year_id')->nullable()->after('semester')->constrained('years')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('term_closures', function (Blueprint $table) {
            $table->dropConstrainedForeignId('created_year_id');
        });
    }
};
