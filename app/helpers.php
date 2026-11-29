<?php

if (! function_exists('isActiveRoute')) {
    function isActiveRoute(string|array $routeName, string|bool $type = 'active'): string
    {
        if (! request()->routeIs($routeName)) {
            return '';
        }

        return match ($type) {
            'open' => 'open',
            'active' => 'active',
            'both', true => 'active open',
            default => '',
        };
    }
}

if (! function_exists('currentYear')) {
    function currentYear(): ?\App\Models\Year
    {
        return \App\Models\Year::current();
    }
}

if (! function_exists('currentSemester')) {
    function currentSemester(): ?\App\Enums\Semester
    {
        return \App\Models\Year::currentSemester();
    }
}

if (! function_exists('arDate')) {
    /**
     * Format a date in Arabic regardless of the application locale.
     */
    function arDate(?\Carbon\CarbonInterface $date, string $format = 'l j F Y — g:i A'): string
    {
        return $date === null ? '' : $date->copy()->locale('ar')->translatedFormat($format);
    }
}

if (! function_exists('arDiff')) {
    /**
     * Human relative time in Arabic ("منذ ساعتين", "بعد 3 أيام").
     */
    function arDiff(?\Carbon\CarbonInterface $date): string
    {
        return $date === null ? '' : $date->copy()->locale('ar')->diffForHumans();
    }
}

if (! function_exists('formatMark')) {
    /**
     * Drop trailing zeros from a mark: 7.50 → 7.5, 10.00 → 10.
     */
    function formatMark(float|int|string|null $value): string
    {
        return rtrim(rtrim(number_format((float) $value, 2, '.', ''), '0'), '.');
    }
}
