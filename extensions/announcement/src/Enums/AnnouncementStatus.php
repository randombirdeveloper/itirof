<?php

declare(strict_types=1);

namespace Extensions\Announcement\Enums;

enum AnnouncementStatus: string
{
    case ACTIVE = 'active';
    case DRAFT = 'draft';
    case ARCHIVED = 'archived';

    public function label(): string
    {
        return match ($this) {
            self::ACTIVE => 'ext.announcement.status.active',
            self::DRAFT => 'ext.announcement.status.draft',
            self::ARCHIVED => 'ext.announcement.status.archived',
        };
    }
}
