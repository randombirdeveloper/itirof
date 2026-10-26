<?php

declare(strict_types=1);

namespace App\Enums;

enum ThemeSurfaceMode: string
{
    case LIGHT = 'light';
    case DARK = 'dark';
    case MIDNIGHT = 'midnight';
    case OCEAN = 'ocean';

    public function label(): string
    {
        return match ($this) {
            self::LIGHT => LangKey::THEME_MODE_LIGHT->value,
            self::DARK => LangKey::THEME_MODE_DARK->value,
            self::MIDNIGHT => LangKey::THEME_MODE_MIDNIGHT->value,
            self::OCEAN => LangKey::THEME_MODE_OCEAN->value,
        };
    }
}
