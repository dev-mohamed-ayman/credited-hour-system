<?php

namespace App\Enums\Student;

enum StudentActivityEvent: string
{
    case CREATED = 'created';
    case UPDATED = 'updated';
    case DELETED = 'deleted';
    case RESTORED = 'restored';

    public function label(): string
    {
        return match ($this) {
            self::CREATED => 'إضافة',
            self::UPDATED => 'تعديل',
            self::DELETED => 'حذف',
            self::RESTORED => 'استرجاع',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::CREATED => 'success',
            self::UPDATED => 'info',
            self::DELETED => 'danger',
            self::RESTORED => 'warning',
        };
    }
}
