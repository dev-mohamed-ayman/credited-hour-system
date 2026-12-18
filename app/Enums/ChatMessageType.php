<?php

namespace App\Enums;

enum ChatMessageType: string
{
    case TEXT = 'text';
    case IMAGE = 'image';
    case FILE = 'file';
    case VOICE = 'voice';

    public function label(): string
    {
        return match ($this) {
            self::TEXT => 'رسالة',
            self::IMAGE => 'صورة',
            self::FILE => 'ملف',
            self::VOICE => 'رسالة صوتية',
        };
    }

    public function hasAttachment(): bool
    {
        return $this !== self::TEXT;
    }
}
