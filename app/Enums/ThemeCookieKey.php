<?php

declare(strict_types=1);

namespace App\Enums;

enum ThemeCookieKey: string
{
    case MODE = 'theme_mode';
    case ACCENT = 'theme_accent';
    case FONT = 'theme_font';
    case NAV = 'theme_nav';
    case COLUMNS = 'theme_columns';

    public function label(): string
    {
        return $this->value;
    }
}
