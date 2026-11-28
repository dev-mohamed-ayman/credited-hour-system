<?php

use App\Enums\Student\WithdrawalRefundStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('student_withdrawals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('year_id')->nullable()->constrained('years')->nullOnDelete();
            $table->string('semester')->nullable();
            $table->string('previous_status')->nullable();
            $table->text('reason')->nullable();

            $table->string('refund_status')->default(WithdrawalRefundStatus::NONE->value);
            $table->decimal('refund_amount', 10, 2)->default(0);
            $table->decimal('refunded_amount', 10, 2)->default(0);
            $table->json('reversal_snapshot')->nullable();

            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('confirmed_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('confirmed_at')->nullable();
            $table->text('confirmation_notes')->nullable();

            $table->timestamps();

            $table->index(['refund_status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_withdrawals');
    }
};
