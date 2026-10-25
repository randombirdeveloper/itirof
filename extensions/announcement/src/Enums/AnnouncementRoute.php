<?php

declare(strict_types=1);

namespace Extensions\Announcement\Enums;

enum AnnouncementRoute: string
{
    case ADMIN_INDEX = 'announcement.admin.index';
    case ADMIN_STORE = 'announcement.admin.store';
    case ADMIN_STATUS = 'announcement.admin.status';
    case ADMIN_DELETE = 'announcement.admin.delete';

    public function label(): string
    {
        return $this->value;
    }
}
