<?php

namespace App\Livewire\Concerns;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Checks the current password before changing it, with a limit on wrong guesses so a
 * left-open session cannot be used to guess the password and lock its owner out.
 */
trait ChecksCurrentPassword
{
    public const MAX_WRONG_CURRENT_PASSWORDS = 5;

    public const WRONG_CURRENT_PASSWORD_LOCKOUT_SECONDS = 900;

    /**
     * Adds the error to current_password and returns false when the password is wrong or
     * too many wrong guesses were made.
     */
    protected function currentPasswordMatches(Authenticatable $user, string $guard): bool
    {
        $key = "current-password:{$guard}:".$user->getAuthIdentifier();

        if (RateLimiter::tooManyAttempts($key, self::MAX_WRONG_CURRENT_PASSWORDS)) {
            $minutes = max(1, (int) ceil(RateLimiter::availableIn($key) / 60));
            $this->addError('current_password', "محاولات خاطئة كثيرة. حاول مرة أخرى بعد {$minutes} دقيقة.");

            return false;
        }

        if (! Hash::check($this->current_password, $user->getAuthPassword())) {
            RateLimiter::hit($key, self::WRONG_CURRENT_PASSWORD_LOCKOUT_SECONDS);
            $this->addError('current_password', 'كلمة المرور الحالية غير صحيحة');

            return false;
        }

        RateLimiter::clear($key);

        return true;
    }
}
