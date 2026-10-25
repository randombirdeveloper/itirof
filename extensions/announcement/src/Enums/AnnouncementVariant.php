<?php

declare(strict_types=1);

namespace Extensions\Announcement\Enums;

enum AnnouncementVariant: string
{
    case PRIMARY = 'primary';
    case INFO = 'info';
    case EMERALD = 'emerald';
    case AMBER = 'amber';
    case CRIMSON = 'crimson';

    public function label(): string
    {
        return match ($this) {
            self::PRIMARY => 'ext.announcement.variant.primary',
            self::INFO => 'ext.announcement.variant.info',
            self::EMERALD => 'ext.announcement.variant.emerald',
            self::AMBER => 'ext.announcement.variant.amber',
            self::CRIMSON => 'ext.announcement.variant.crimson',
        };
    }

    public function defaultIcon(): string
    {
        return match ($this) {
            self::PRIMARY => 'fa-solid fa-bullhorn',
            self::INFO => 'fa-solid fa-circle-info',
            self::EMERALD => 'fa-solid fa-shield-check',
            self::AMBER => 'fa-solid fa-bell',
            self::CRIMSON => 'fa-solid fa-triangle-exclamation',
        };
    }
}
