<?php

declare(strict_types=1);

namespace App\Enums;

enum ThemeNavigationStyle: string
{
    case HEADER = 'header';
    case SIDEBAR = 'sidebar';

    public function label(): string
    {
        return match ($this) {
            self::HEADER => LangKey::THEME_NAV_HEADER->value,
            self::SIDEBAR => LangKey::THEME_NAV_SIDEBAR->value,
        };
    }
}
