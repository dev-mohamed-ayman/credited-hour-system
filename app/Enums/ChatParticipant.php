<?php

namespace App\Enums;

enum ChatParticipant: string
{
    case STUDENT = 'student';
    case ADVISOR = 'advisor';

    public function other(): self
    {
        return $this === self::STUDENT ? self::ADVISOR : self::STUDENT;
    }

    public function label(): string
    {
        return match ($this) {
            self::STUDENT => 'الطالب',
            self::ADVISOR => 'المرشد الأكاديمي',
        };
    }
}
