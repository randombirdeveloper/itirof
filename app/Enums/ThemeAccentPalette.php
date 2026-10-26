<?php

declare(strict_types=1);

namespace App\Enums;

enum ThemeAccentPalette: string
{
    case CRIMSON = 'crimson';
    case BLUE = 'blue';
    case EMERALD = 'emerald';
    case CYAN = 'cyan';
    case AMBER = 'amber';

    public function label(): string
    {
        return match ($this) {
            self::CRIMSON => LangKey::THEME_ACCENT_CRIMSON->value,
            self::BLUE => LangKey::THEME_ACCENT_BLUE->value,
            self::EMERALD => LangKey::THEME_ACCENT_EMERALD->value,
            self::CYAN => LangKey::THEME_ACCENT_CYAN->value,
            self::AMBER => LangKey::THEME_ACCENT_AMBER->value,
        };
    }
}
