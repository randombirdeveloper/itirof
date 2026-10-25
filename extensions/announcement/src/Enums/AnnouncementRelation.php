<?php

declare(strict_types=1);

namespace Extensions\Announcement\Enums;

enum AnnouncementRelation: string
{
    case TRANSLATIONS = 'translations';

    public function label(): string
    {
        return $this->value;
    }
}
