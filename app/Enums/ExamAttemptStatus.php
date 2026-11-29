<?php

namespace App\Enums;

enum ExamAttemptStatus: string
{
    case IN_PROGRESS = 'in_progress';
    case SUBMITTED = 'submitted';
    case EXPIRED = 'expired';
    case TERMINATED = 'terminated';

    public function label(): string
    {
        return match ($this) {
            self::IN_PROGRESS => 'جاري الحل',
            self::SUBMITTED => 'تم التسليم',
            self::EXPIRED => 'سُلّم تلقائيًا (انتهى الوقت)',
            self::TERMINATED => 'سُلّم تلقائيًا (تجاوز حد المخالفات)',
        };
    }

    public function isFinished(): bool
    {
        return $this !== self::IN_PROGRESS;
    }
}
