<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * How much of a paid ticket was paid in cash and how much by card. Tickets already paid
     * fully in cash or fully by card are filled in; earlier mixed payments stay unknown.
     */
    public function up(): void
    {
        Schema::table('student_fee_tickets', function (Blueprint $table) {
            $table->decimal('cash_amount', 10, 2)->nullable()->after('payment_method');
            $table->decimal('credit_amount', 10, 2)->nullable()->after('cash_amount');
        });

        DB::table('student_fee_tickets')->where('status', 'paid')
            ->where(fn ($query) => $query->where('payment_method', 'cash')->orWhereNull('payment_method'))
            ->update(['cash_amount' => DB::raw('amount'), 'credit_amount' => 0]);

        DB::table('student_fee_tickets')->where('status', 'paid')->where('payment_method', 'credit')
            ->update(['cash_amount' => 0, 'credit_amount' => DB::raw('amount')]);
    }

    public function down(): void
    {
        Schema::table('student_fee_tickets', function (Blueprint $table) {
            $table->dropColumn(['cash_amount', 'credit_amount']);
        });
    }
};
