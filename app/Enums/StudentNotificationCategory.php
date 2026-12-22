<?php

namespace App\Enums;

enum StudentNotificationCategory: string
{
    case EXAMS = 'exams';
    case MATERIALS = 'materials';
    case ANNOUNCEMENTS = 'announcements';
    case RESULTS = 'results';
    case FINANCE = 'finance';
    case AFFAIRS = 'affairs';
    case CHAT = 'chat';

    public function label(): string
    {
        return match ($this) {
            self::EXAMS => 'الامتحانات',
            self::MATERIALS => 'المحتوى الجديد',
            self::ANNOUNCEMENTS => 'الإعلانات',
            self::RESULTS => 'النتائج',
            self::FINANCE => 'المالية',
            self::AFFAIRS => 'شؤون الطلاب',
            self::CHAT => 'رسائل المرشد الأكاديمي',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::EXAMS => 'نشر امتحان جديد، تذكير قبل البدء وقبل الإغلاق، وإعلان درجة الامتحان',
            self::MATERIALS => 'رفع ملفات ومحاضرات جديدة في موادك',
            self::ANNOUNCEMENTS => 'إعلانات دكاترة المواد وإدارة المعهد',
            self::RESULTS => 'إعلان نتيجة الترم الرسمية',
            self::FINANCE => 'تذاكر الرسوم، رصيد المحفظة، والخصومات',
            self::AFFAIRS => 'الإنذارات، الأعذار، وطلبات التحويل',
            self::CHAT => 'الرسائل الجديدة من مرشدك الأكاديمي',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::EXAMS => 'tabler-checklist',
            self::MATERIALS => 'tabler-file-text',
            self::ANNOUNCEMENTS => 'tabler-speakerphone',
            self::RESULTS => 'tabler-certificate',
            self::FINANCE => 'tabler-wallet',
            self::AFFAIRS => 'tabler-building-community',
            self::CHAT => 'tabler-messages',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::EXAMS => 'danger',
            self::MATERIALS => 'primary',
            self::ANNOUNCEMENTS => 'warning',
            self::RESULTS => 'success',
            self::FINANCE => 'info',
            self::AFFAIRS => 'secondary',
            self::CHAT => 'primary',
        };
    }
}
