<?php

namespace App\Livewire\Concerns;

use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

/**
 * Brute-force protection for the login screens: a few wrong passwords lock that account
 * from that address for a while, and many wrong passwords from one address (guessing
 * across accounts) lock the address. A successful login clears the account's counter.
 */
trait ThrottlesLoginAttempts
{
    public const MAX_ATTEMPTS_PER_ACCOUNT = 5;

    public const MAX_ATTEMPTS_PER_ADDRESS = 30;

    public const LOCKOUT_SECONDS = 300;

    /**
     * Adds the lockout message to the field and returns true when logging in is blocked.
     */
    protected function loginIsThrottled(string $portal, string $identifier, string $field): bool
    {
        foreach ($this->loginThrottleKeys($portal, $identifier) as $key => $maxAttempts) {
            if (RateLimiter::tooManyAttempts($key, $maxAttempts)) {
                $minutes = max(1, (int) ceil(RateLimiter::availableIn($key) / 60));
                $this->addError($field, "محاولات دخول خاطئة كثيرة. حاول مرة أخرى بعد {$minutes} دقيقة.");

                return true;
            }
        }

        return false;
    }

    protected function recordFailedLogin(string $portal, string $identifier): void
    {
        foreach (array_keys($this->loginThrottleKeys($portal, $identifier)) as $key) {
            RateLimiter::hit($key, self::LOCKOUT_SECONDS);
        }
    }

    protected function clearFailedLogins(string $portal, string $identifier): void
    {
        RateLimiter::clear(array_key_first($this->loginThrottleKeys($portal, $identifier)));
    }

    /**
     * @return array<string, int> limiter key => attempts allowed
     */
    private function loginThrottleKeys(string $portal, string $identifier): array
    {
        $address = (string) request()->ip();

        return [
            "login:{$portal}:".Str::transliterate(Str::lower(trim($identifier))).'|'.$address => self::MAX_ATTEMPTS_PER_ACCOUNT,
            "login:{$portal}:address|".$address => self::MAX_ATTEMPTS_PER_ADDRESS,
        ];
    }
}
