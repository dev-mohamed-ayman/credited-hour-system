<?php

namespace App\Enums;

enum SurveyQuestionType: string
{
    case RATING = 'rating';
    case CHOICE = 'choice';
    case TEXT = 'text';

    public function label(): string
    {
        return match ($this) {
            self::RATING => 'تقييم من 1 إلى 5',
            self::CHOICE => 'اختيار من متعدد',
            self::TEXT => 'إجابة نصية',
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
