<?php

namespace App\Models;

use App\Enums\Semester;
use App\Enums\Student\StudentStatus;
use App\Enums\Student\WithdrawalRefundStatus;
use App\Traits\LogsStudentActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentWithdrawal extends Model
{
    /** @use HasFactory<\Database\Factories\StudentWithdrawalFactory> */
    use HasFactory, LogsStudentActivity;

    protected $fillable = [
        'student_id',
        'year_id',
        'semester',
        'previous_status',
        'reason',
        'refund_status',
        'refund_amount',
        'refunded_amount',
        'reversal_snapshot',
        'created_by_user_id',
        'confirmed_by_user_id',
        'confirmed_at',
        'confirmation_notes',
    ];

    protected function casts(): array
    {
        return [
            'semester' => Semester::class,
            'previous_status' => StudentStatus::class,
            'refund_status' => WithdrawalRefundStatus::class,
            'refund_amount' => 'decimal:2',
            'refunded_amount' => 'decimal:2',
            'reversal_snapshot' => 'array',
            'confirmed_at' => 'datetime',
        ];
    }

    public function isAwaitingRefund(): bool
    {
        return $this->refund_status === WithdrawalRefundStatus::PENDING;
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class)->withTrashed();
    }

    public function year(): BelongsTo
    {
        return $this->belongsTo(Year::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public function confirmedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by_user_id');
    }
}
