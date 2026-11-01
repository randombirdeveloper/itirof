<?php

declare(strict_types=1);

namespace App\Enums;

enum AdminNavGroup: string
{
    case OVERVIEW = 'overview';
    case CONTENT = 'content';
    case COMMUNITY = 'community';
    case MODERATION = 'moderation';
    case ACCESS = 'access';
    case SYSTEM = 'system';
    case EXTENSIONS = 'extensions';

    public function label(): string
    {
        return match ($this) {
            self::OVERVIEW => LangKey::ADMIN_NAV_GROUP_OVERVIEW->value,
            self::CONTENT => LangKey::ADMIN_NAV_GROUP_CONTENT->value,
            self::COMMUNITY => LangKey::ADMIN_NAV_GROUP_COMMUNITY->value,
            self::MODERATION => LangKey::ADMIN_NAV_GROUP_MODERATION->value,
            self::ACCESS => LangKey::ADMIN_NAV_GROUP_ACCESS->value,
            self::SYSTEM => LangKey::ADMIN_NAV_GROUP_SYSTEM->value,
            self::EXTENSIONS => LangKey::ADMIN_NAV_GROUP_EXTENSIONS->value,
        };
    }

    public function order(): int
    {
        return match ($this) {
            self::OVERVIEW => 10,
            self::CONTENT => 20,
            self::COMMUNITY => 30,
            self::MODERATION => 40,
            self::ACCESS => 50,
            self::SYSTEM => 60,
            self::EXTENSIONS => 70,
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::OVERVIEW => 'fa-solid fa-gauge-high',
            self::CONTENT => 'fa-solid fa-layer-group',
            self::COMMUNITY => 'fa-solid fa-comments',
            self::MODERATION => 'fa-solid fa-shield-halved',
            self::ACCESS => 'fa-solid fa-user-shield',
            self::SYSTEM => 'fa-solid fa-gear',
            self::EXTENSIONS => 'fa-solid fa-puzzle-piece',
        };
    }
}
