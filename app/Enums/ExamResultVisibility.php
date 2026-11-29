<?php

namespace App\Enums;

enum ExamResultVisibility: string
{
    case IMMEDIATE = 'immediate';
    case AFTER_CLOSE = 'after_close';
    case MANUAL = 'manual';

    public function label(): string
    {
        return match ($this) {
            self::IMMEDIATE => 'تظهر فور التسليم',
            self::AFTER_CLOSE => 'تظهر بعد انتهاء موعد الامتحان',
            self::MANUAL => 'يصدرها الدكتور يدويًا',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $case) => [$case->value => $case->label()])->all();
    }
}
