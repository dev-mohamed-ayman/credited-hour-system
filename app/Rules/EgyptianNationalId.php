<?php

namespace App\Rules;

use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * An Egyptian national ID: 14 digits laid out as C YYMMDD GG SSSS K, where C is the
 * century (2 = 1900s, 3 = 2000s), YYMMDD the birth date, GG the governorate code,
 * SSSS the serial (its last digit odd for males) and K a check digit.
 */
class EgyptianNationalId implements ValidationRule
{
    /**
     * @var array<int, string>
     */
    public const GOVERNORATE_CODES = [
        '01', '02', '03', '04', '11', '12', '13', '14', '15', '16', '17', '18', '19',
        '21', '22', '23', '24', '25', '26', '27', '28', '29', '31', '32', '33', '34', '35', '88',
    ];

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $value = (string) $value;

        if (! preg_match('/^\d{14}$/', $value)) {
            $fail('الرقم القومي يجب أن يتكون من 14 رقماً بالضبط.');

            return;
        }

        if (! in_array($value[0], ['2', '3'], true)) {
            $fail('الرقم القومي يجب أن يبدأ بالرقم 2 أو 3.');

            return;
        }

        $birthDate = self::birthDate($value);

        if ($birthDate === null || $birthDate->isFuture()) {
            $fail('تاريخ الميلاد المسجل في الرقم القومي غير صحيح.');

            return;
        }

        if (! in_array(substr($value, 7, 2), self::GOVERNORATE_CODES, true)) {
            $fail('كود المحافظة في الرقم القومي غير صحيح.');
        }
    }

    /**
     * The birth date encoded in a national ID, or null when it is not a real date.
     */
    public static function birthDate(string $nationalId): ?CarbonImmutable
    {
        if (! preg_match('/^[23]\d{13}$/', $nationalId)) {
            return null;
        }

        $year = ($nationalId[0] === '2' ? 1900 : 2000) + (int) substr($nationalId, 1, 2);
        $month = (int) substr($nationalId, 3, 2);
        $day = (int) substr($nationalId, 5, 2);

        if (! checkdate($month, $day, $year)) {
            return null;
        }

        return CarbonImmutable::create($year, $month, $day)->startOfDay();
    }

    /**
     * The gender encoded in a national ID: the 13th digit is odd for males.
     */
    public static function gender(string $nationalId): ?string
    {
        if (! preg_match('/^\d{14}$/', $nationalId)) {
            return null;
        }

        return ((int) $nationalId[12]) % 2 === 1 ? 'male' : 'female';
    }
}
