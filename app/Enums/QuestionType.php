<?php

namespace App\Enums;

enum QuestionType: string
{
    case SINGLE_CHOICE = 'single_choice';
    case TRUE_FALSE = 'true_false';

    public function label(): string
    {
        return match ($this) {
            self::SINGLE_CHOICE => 'اختيار من متعدد',
            self::TRUE_FALSE => 'صح أو خطأ',
        };
    }
}
