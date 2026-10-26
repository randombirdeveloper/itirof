<?php

declare(strict_types=1);

namespace App\Enums;

enum ThemeColumnLayout: string
{
    case SINGLE = 'single';
    case DOUBLE = 'double';
    case TRIPLE = 'triple';

    public function label(): string
    {
        return match ($this) {
            self::SINGLE => LangKey::THEME_COLUMNS_SINGLE->value,
            self::DOUBLE => LangKey::THEME_COLUMNS_DOUBLE->value,
            self::TRIPLE => LangKey::THEME_COLUMNS_TRIPLE->value,
        };
    }
}
