<?php

namespace App\Services;

use App\Enums\Semester;
use App\Enums\Student\StudentStatus;
use App\Enums\Student\WithdrawalRefundStatus;
use App\Exceptions\StudentWithdrawalException;
use App\Models\ExamCommitteeStudent;
use App\Models\Registration;
use App\Models\Student;
use App\Models\StudentFeeTicket;
use App\Models\StudentWithdrawal;
use App\Models\User;
use App\Models\Year;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * File withdrawal (سحب ملف). The withdrawal itself takes effect the moment student affairs
 * records it: the current term is unwound and the student leaves. What stays open is the
 * money — whatever is left in the wallet must be handed to the student, and a permission
 * holder confirms when that happened.
 */
class StudentWithdrawalService
{
    public function __construct(
        protected RegistrationBillingService $billingService,
        protected WalletService $walletService,
        protected DiscountService $discountService,
    ) {}

    public function assertCanWithdraw(Student $student): void
    {
        if ($student->status === StudentStatus::WITHDRAWN) {
            throw new StudentWithdrawalException('تم سحب ملف هذا الطالب بالفعل.');
        }

        if ($student->status === StudentStatus::GRADUATED) {
            throw new StudentWithdrawalException('لا يمكن سحب ملف طالب خريج.');
        }
    }

    /**
     * What withdrawing would undo and how much the student would be owed.
     *
     * @return array{registrations: int, courses: int, registration_refund: float, wallet_balance: float, expected_refund: float, cancelled_tickets: int, exam_committees: int}
     */
    public function preview(Student $student): array
    {
        $registrations = $this->currentRegistrations($student)->load('courses');
        $registrationRefund = round((float) $registrations->sum('charged_amount'), 2);
        $walletBalance = round($this->walletService->getBalance($student), 2);

        return [
            'registrations' => $registrations->count(),
            'courses' => $registrations->sum(fn (Registration $registration) => $registration->courses->count()),
            'registration_refund' => $registrationRefund,
            'wallet_balance' => $walletBalance,
            'expected_refund' => round($walletBalance + $registrationRefund, 2),
            'cancelled_tickets' => $this->unpaidTicketsQuery($student)->count(),
            'exam_committees' => $this->currentCommitteeSeatsQuery($student)->count(),
        ];
    }

    /**
     * Withdraw the student's file now and record what the student is owed.
     */
    public function withdraw(Student $student, ?string $reason, User $actor): StudentWithdrawal
    {
        $student->refresh();

        $this->assertCanWithdraw($student);

        return DB::transaction(function () use ($student, $reason, $actor) {
            $year = Year::current();
            $snapshot = ['registrations' => [], 'cancelled_tickets' => [], 'exam_committees' => []];

            foreach ($this->currentRegistrations($student)->load('courses.course') as $registration) {
                $this->billingService->refundAll($registration, $actor);

                $snapshot['registrations'][] = [
                    'id' => $registration->id,
                    'status' => $registration->status?->value,
                    'charged_amount' => (float) $registration->charged_amount,
                    'courses' => $registration->courses->map(fn ($enrollment) => [
                        'course_id' => $enrollment->course_id,
                        'code' => $enrollment->course?->code,
                        'name' => $enrollment->course?->name,
                    ])->all(),
                ];

                $registration->courses->each->delete();
                $registration->delete();
            }

            foreach ($this->unpaidTicketsQuery($student)->get() as $ticket) {
                $snapshot['cancelled_tickets'][] = ['id' => $ticket->id, 'ticket_number' => $ticket->ticket_number, 'amount' => (float) $ticket->amount];

                $ticket->forceFill(['status' => 'cancelled'])->save();
            }

            foreach ($this->currentCommitteeSeatsQuery($student)->get() as $seat) {
                $snapshot['exam_committees'][] = ['exam_committee_id' => $seat->exam_committee_id, 'seat_number' => $seat->seat_number];

                $seat->delete();
            }

            $this->discountService->revokeActiveForStudent($student, 'سحب ملف', $actor);

            $previousStatus = $student->status;
            $student->forceFill(['status' => StudentStatus::WITHDRAWN])->save();

            $refundAmount = round($this->walletService->getBalance($student), 2);

            return StudentWithdrawal::create([
                'student_id' => $student->id,
                'year_id' => $year?->id ?? $student->year_id,
                'semester' => Year::currentSemester()?->value ?? $student->semester?->value,
                'previous_status' => $previousStatus?->value,
                'reason' => $reason,
                'refund_status' => $refundAmount > 0 ? WithdrawalRefundStatus::PENDING : WithdrawalRefundStatus::NONE,
                'refund_amount' => $refundAmount,
                'reversal_snapshot' => $snapshot,
                'created_by_user_id' => $actor->id,
            ]);
        });
    }

    /**
     * Confirm the student has received the money owed. The wallet is emptied so the
     * balance can never be paid out twice.
     */
    public function confirmRefund(StudentWithdrawal $withdrawal, User $actor, ?string $notes = null): void
    {
        DB::transaction(function () use ($withdrawal, $actor, $notes) {
            $withdrawal = StudentWithdrawal::query()->lockForUpdate()->findOrFail($withdrawal->id);

            if (! $withdrawal->isAwaitingRefund()) {
                throw new StudentWithdrawalException('لا توجد مستحقات معلقة لهذا الطلب.');
            }

            $student = $withdrawal->student;
            $balance = round($this->walletService->getBalance($student), 2);

            if ($balance > 0) {
                $this->walletService->withdraw(
                    student: $student,
                    amount: $balance,
                    yearId: $withdrawal->year_id ?? $student->year_id,
                    semester: $withdrawal->semester ?? Semester::FIRST,
                    reason: 'صرف مستحقات الطالب بعد سحب الملف',
                    reference: $withdrawal,
                    performedBy: $actor,
                );
            }

            $withdrawal->forceFill([
                'refund_status' => WithdrawalRefundStatus::REFUNDED,
                'refunded_amount' => $balance,
                'confirmed_by_user_id' => $actor->id,
                'confirmed_at' => now(),
                'confirmation_notes' => $notes,
            ])->save();
        });
    }

    /**
     * @return Collection<int, Registration>
     */
    protected function currentRegistrations(Student $student): Collection
    {
        $year = Year::current();
        $semester = Year::currentSemester();

        if (! $year || ! $semester) {
            return new Collection;
        }

        return Registration::query()
            ->where('student_id', $student->id)
            ->where('year_id', $year->id)
            ->where('semester', $semester->value)
            ->get();
    }

    /**
     * @return Builder<StudentFeeTicket>
     */
    protected function unpaidTicketsQuery(Student $student): Builder
    {
        return StudentFeeTicket::query()->where('student_id', $student->id)->unpaid();
    }

    /**
     * @return Builder<ExamCommitteeStudent>
     */
    protected function currentCommitteeSeatsQuery(Student $student): Builder
    {
        $year = Year::current();
        $semester = Year::currentSemester();

        return ExamCommitteeStudent::query()
            ->where('student_id', $student->id)
            ->whereHas('committee', fn (Builder $committee) => $committee
                ->where('year_id', $year?->id)
                ->where('semester', $semester?->value));
    }
}
