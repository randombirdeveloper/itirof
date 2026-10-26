<?php

declare(strict_types=1);

namespace App\Enums;

enum ThemeFontStyle: string
{
    case DYNAMIC = 'dynamic';
    case HANDWRITING = 'handwriting';

    public function label(): string
    {
        return match ($this) {
            self::DYNAMIC => LangKey::THEME_FONT_DYNAMIC->value,
            self::HANDWRITING => LangKey::THEME_FONT_HANDWRITING->value,
        };
    }
}
