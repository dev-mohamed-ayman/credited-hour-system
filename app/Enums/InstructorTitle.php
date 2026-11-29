<?php

namespace App\Enums;

enum InstructorTitle: string
{
    case PROFESSOR = 'professor';
    case ASSOCIATE_PROFESSOR = 'associate_professor';
    case LECTURER = 'lecturer';
    case ASSISTANT_LECTURER = 'assistant_lecturer';
    case INSTRUCTOR = 'instructor';

    public function label(): string
    {
        return match ($this) {
            self::PROFESSOR => 'أستاذ',
            self::ASSOCIATE_PROFESSOR => 'أستاذ مساعد',
            self::LECTURER => 'مدرس',
            self::ASSISTANT_LECTURER => 'مدرس مساعد',
            self::INSTRUCTOR => 'محاضر',
        };
    }

    /**
     * Short honorific shown before the name ("د." for doctors, "أ." otherwise).
     */
    public function prefix(): string
    {
        return match ($this) {
            self::PROFESSOR, self::ASSOCIATE_PROFESSOR => 'أ.د.',
            self::LECTURER => 'د.',
            self::ASSISTANT_LECTURER, self::INSTRUCTOR => 'أ.',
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
