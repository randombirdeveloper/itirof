<?php

declare(strict_types=1);

namespace Extensions\Announcement\Enums;

enum AnnouncementPermission: string
{
    case VIEW = 'announcement.view';
    case MANAGE = 'announcement.manage';

    public function label(): string
    {
        return $this->value;
    }
}
