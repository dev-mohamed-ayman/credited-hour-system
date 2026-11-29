<?php

namespace App\Enums;

enum ExamViolationType: string
{
    case TAB_HIDDEN = 'tab_hidden';
    case WINDOW_BLUR = 'window_blur';
    case SCREENSHOT_KEY = 'screenshot_key';
    case FULLSCREEN_EXIT = 'fullscreen_exit';
    case MULTIPLE_SCREENS = 'multiple_screens';

    public function label(): string
    {
        return match ($this) {
            self::TAB_HIDDEN => 'غادر تبويب الامتحان',
            self::WINDOW_BLUR => 'خرج من نافذة المتصفح',
            self::SCREENSHOT_KEY => 'حاول أخذ لقطة شاشة',
            self::FULLSCREEN_EXIT => 'خرج من وضع ملء الشاشة',
            self::MULTIPLE_SCREENS => 'يستخدم أكثر من شاشة',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::TAB_HIDDEN => 'tabler-eye-off',
            self::WINDOW_BLUR => 'tabler-app-window',
            self::SCREENSHOT_KEY => 'tabler-screenshot',
            self::FULLSCREEN_EXIT => 'tabler-arrows-minimize',
            self::MULTIPLE_SCREENS => 'tabler-devices-pc',
        };
    }

    /**
     * Whether the event counts toward the exam's violation limit (the rest are only logged).
     */
    public function counts(): bool
    {
        return match ($this) {
            self::TAB_HIDDEN, self::WINDOW_BLUR, self::SCREENSHOT_KEY => true,
            self::FULLSCREEN_EXIT, self::MULTIPLE_SCREENS => false,
        };
    }

    /**
     * Whether the event is logged at most once per attempt.
     */
    public function loggedOnce(): bool
    {
        return $this === self::MULTIPLE_SCREENS;
    }
}
