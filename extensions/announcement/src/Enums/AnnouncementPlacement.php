<?php

declare(strict_types=1);

namespace Extensions\Announcement\Enums;

enum AnnouncementPlacement: string
{
    case BANNER = 'banner';
    case SIDEBAR = 'sidebar';
    case BOTH = 'both';

    public function label(): string
    {
        return match ($this) {
            self::BANNER => 'ext.announcement.placement.banner',
            self::SIDEBAR => 'ext.announcement.placement.sidebar',
            self::BOTH => 'ext.announcement.placement.both',
        };
    }
}
