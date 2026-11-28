<?php

namespace App\Enums\Student;

enum WithdrawalRefundStatus: string
{
    case NONE = 'none';             // لا توجد مستحقات
    case PENDING = 'pending';       // في انتظار تأكيد صرف المستحقات
    case REFUNDED = 'refunded';     // تم صرف المستحقات

    public function label(): string
    {
        return match ($this) {
            self::NONE => 'لا توجد مستحقات',
            self::PENDING => 'في انتظار صرف المستحقات',
            self::REFUNDED => 'تم صرف المستحقات',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::NONE => 'bg-label-secondary',
            self::PENDING => 'bg-label-warning',
            self::REFUNDED => 'bg-label-success',
        };
    }
}
