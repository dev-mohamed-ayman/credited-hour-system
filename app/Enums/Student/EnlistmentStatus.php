<?php

namespace App\Enums\Student;

enum EnlistmentStatus: string
{
    case DEFERMENT = 'deferment';                       // له حق التأجيل
    case TEMPORARY_EXEMPTION = 'temporary_exemption';   // إعفاء مؤقت
    case FINAL_EXEMPTION = 'final_exemption';           // إعفاء نهائي
    case SERVED = 'served';                             // أدى الخدمة

    public function label(): string
    {
        return match ($this) {
            self::DEFERMENT => 'له حق التأجيل',
            self::TEMPORARY_EXEMPTION => 'إعفاء مؤقت',
            self::FINAL_EXEMPTION => 'إعفاء نهائي',
            self::SERVED => 'أدى الخدمة',
        };
    }
}
