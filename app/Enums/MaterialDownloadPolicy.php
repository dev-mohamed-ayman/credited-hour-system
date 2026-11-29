<?php

namespace App\Enums;

/**
 * Per-file download override set by the admin. INHERIT follows the course's
 * allow_material_downloads flag.
 */
enum MaterialDownloadPolicy: string
{
    case INHERIT = 'inherit';
    case ALLOW = 'allow';
    case DENY = 'deny';

    public function label(): string
    {
        return match ($this) {
            self::INHERIT => 'حسب إعداد المادة',
            self::ALLOW => 'مسموح بالتحميل',
            self::DENY => 'عرض فقط',
        };
    }
}
