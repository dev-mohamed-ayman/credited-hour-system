<?php

namespace App\Enums;

enum RegistrationStatus: string
{
    case PENDING = 'pending';
    case APPROVED = 'approved';
    case REJECTED = 'rejected';
    case CANCELLED = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::PENDING => 'لم يتم القبول بعد',
            self::APPROVED => 'تم قبول التسجيل',
            self::REJECTED => 'مرفوض',
            self::CANCELLED => 'ملغي',
        };
    }
}
