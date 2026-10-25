<?php

declare(strict_types=1);

namespace App\Enums;

enum AdminNavGroup: string
{
    case OVERVIEW = 'overview';
    case CONTENT = 'content';
    case EXTENSIONS = 'extensions';
    case ACCESS = 'access';

    public function label(): string
    {
        return match ($this) {
            self::OVERVIEW => LangKey::ADMIN_NAV_GROUP_OVERVIEW->value,
            self::CONTENT => LangKey::ADMIN_NAV_GROUP_CONTENT->value,
            self::EXTENSIONS => LangKey::ADMIN_NAV_GROUP_EXTENSIONS->value,
            self::ACCESS => LangKey::ADMIN_NAV_GROUP_ACCESS->value,
        };
    }

    public function order(): int
    {
        return match ($this) {
            self::OVERVIEW => 10,
            self::CONTENT => 20,
            self::EXTENSIONS => 30,
            self::ACCESS => 40,
        };
    }
}
