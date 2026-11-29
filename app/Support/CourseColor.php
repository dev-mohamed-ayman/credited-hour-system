<?php

namespace App\Support;

/**
 * Stable accent colour per course, drawn from a palette that sits well next
 * to the Aboukir green/gold identity.
 */
final class CourseColor
{
    /**
     * @var list<string>
     */
    private const PALETTE = ['#144935', '#1d5f8a', '#7a4b9c', '#a8571c', '#0f766e', '#9c2f4b', '#4b5d16', '#3949ab', '#8a6512', '#2e7d32'];

    public static function for(?string $code): string
    {
        return self::PALETTE[crc32((string) $code) % count(self::PALETTE)];
    }
}
