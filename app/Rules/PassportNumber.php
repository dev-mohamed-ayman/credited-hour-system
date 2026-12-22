<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * A passport number in the ICAO machine-readable format: 6 to 9 Latin letters and digits.
 */
class PassportNumber implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! preg_match('/^[A-Z0-9]{6,9}$/', (string) $value)) {
            $fail('رقم جواز السفر يجب أن يتكون من 6 إلى 9 حروف إنجليزية أو أرقام فقط.');

            return;
        }

        if (preg_match('/^(.)\1+$/', (string) $value)) {
            $fail('رقم جواز السفر غير صحيح.');
        }
    }
}
