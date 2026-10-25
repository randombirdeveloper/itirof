<?php

declare(strict_types=1);

namespace Extensions\Announcement\Enums;

enum AnnouncementTable: string
{
    case ANNOUNCEMENTS = 'an_announcements';
    case ANNOUNCEMENT_TRANSLATIONS = 'an_announcement_translations';

    public function label(): string
    {
        return match ($this) {
            self::ANNOUNCEMENTS => 'Announcements',
            self::ANNOUNCEMENT_TRANSLATIONS => 'Announcement Translations',
        };
    }
}
