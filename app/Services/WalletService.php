<?php

namespace App\Services;

use App\Enums\Semester;
use App\Enums\WalletTransactionType;
use App\Exceptions\InsufficientWalletBalanceException;
use App\Models\Registration;
use App\Models\RegistrationFee;
use App\Models\Student;
use App\Models\StudentWallet;
use App\Models\WalletTransaction;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class WalletService
{
    /**
     * Get the student's wallet balance.
     */
    public function getBalance(Student $student): float
    {
        return (float) $student->wallet()->value('balance') ?? 0.0;
    }

    /**
     * Deposit an amount to the student's wallet.
     */
    public function deposit(
        Student $student,
        float $amount,
        int $yearId,
        Semester|string $semester,
        string $reason,
        ?Model $reference = null,
        ?Model $performedBy = null
    ): WalletTransaction {
        return DB::transaction(function () use ($student, $amount, $yearId, $semester, $reason, $reference, $performedBy) {
            $wallet = StudentWallet::firstOrCreate(
                ['student_id' => $student->id],
                ['balance' => 0]
            );

            $wallet->increment('balance', $amount);

            app(StudentNotifier::class)->walletCredited($student, $amount, $reason);

            return $student->walletTransactions()->create([
                'year_id' => $yearId,
                'semester' => $semester instanceof Semester ? $semester->value : $semester,
                'amount' => $amount,
                'type' => WalletTransactionType::DEPOSIT,
                'reason' => $reason,
                'reference_type' => $reference?->getMorphClass(),
                'reference_id' => $reference?->getKey(),
                'performed_by_type' => $performedBy?->getMorphClass(),
                'performed_by_id' => $performedBy?->getKey(),
            ]);
        });
    }

    /**
     * Withdraw an amount from the student's wallet.
     * The balance is checked with the wallet row locked, so two withdrawals at the same
     * moment can never take the wallet below zero.
     *
     * @throws InsufficientWalletBalanceException
     */
    public function withdraw(
        Student $student,
        float $amount,
        int $yearId,
        Semester|string $semester,
        string $reason,
        ?Model $reference = null,
        ?Model $performedBy = null
    ): WalletTransaction {
        return DB::transaction(function () use ($student, $amount, $yearId, $semester, $reason, $reference, $performedBy) {
            $wallet = StudentWallet::query()->where('student_id', $student->id)->lockForUpdate()->first();

            if ($wallet === null || round((float) $wallet->balance, 2) < round($amount, 2)) {
                throw new InsufficientWalletBalanceException('رصيد المحفظة غير كافٍ.');
            }

            $wallet->decrement('balance', $amount);

            return $student->walletTransactions()->create([
                'year_id' => $yearId,
                'semester' => $semester instanceof Semester ? $semester->value : $semester,
                'amount' => $amount,
                'type' => WalletTransactionType::WITHDRAWAL,
                'reason' => $reason,
                'reference_type' => $reference?->getMorphClass(),
                'reference_id' => $reference?->getKey(),
                'performed_by_type' => $performedBy?->getMorphClass(),
                'performed_by_id' => $performedBy?->getKey(),
            ]);
        });
    }

    /**
     * Give an amount back to the student's wallet. Recorded as a refund rather than a
     * deposit so reversals stay distinguishable from money the student actually paid in.
     */
    public function refund(
        Student $student,
        float $amount,
        int $yearId,
        Semester|string $semester,
        string $reason,
        ?Model $reference = null,
        ?Model $performedBy = null
    ): WalletTransaction {
        return DB::transaction(function () use ($student, $amount, $yearId, $semester, $reason, $reference, $performedBy) {
            $wallet = StudentWallet::firstOrCreate(
                ['student_id' => $student->id],
                ['balance' => 0]
            );

            $wallet->increment('balance', $amount);

            app(StudentNotifier::class)->walletCredited($student, $amount, $reason);

            return $student->walletTransactions()->create([
                'year_id' => $yearId,
                'semester' => $semester instanceof Semester ? $semester->value : $semester,
                'amount' => $amount,
                'type' => WalletTransactionType::REFUND,
                'reason' => $reason,
                'reference_type' => $reference?->getMorphClass(),
                'reference_id' => $reference?->getKey(),
                'performed_by_type' => $performedBy?->getMorphClass(),
                'performed_by_id' => $performedBy?->getKey(),
            ]);
        });
    }

    /**
     * The registration fee settings that apply to a student's specialization and level.
     */
    public function feeSettingFor(Student $student): ?RegistrationFee
    {
        $student->loadMissing(['department.specialization', 'level']);

        return RegistrationFee::query()
            ->where('specialization_id', $student->specializationId())
            ->where('level_id', $student->level_id)
            ->first();
    }

    /**
     * Check if the student has enough balance.
     */
    public function hasEnoughBalance(Student $student, float $amount): bool
    {
        return $this->getBalance($student) >= $amount;
    }

    /**
     * Calculate the registration cost for a given registration record.
     */
    public function calculateRegistrationCost(Registration $registration): float
    {
        $registration->loadMissing(['student.department.specialization', 'student.level', 'courses.course']);

        $feeSetting = $this->feeSettingFor($registration->student);

        if (! $feeSetting) {
            // Default behavior if no fee setting exists
            return 0.0;
        }

        $totalHours = $registration->courses->sum(fn ($rc) => (int) $rc->course->hours);

        $hourPayment = (float) $feeSetting->hour_payment;
        $ministerialPayment = (float) $feeSetting->ministerial_payment;

        return ($totalHours * $hourPayment) + $ministerialPayment;
    }
}
