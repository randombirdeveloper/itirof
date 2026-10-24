<?php

declare(strict_types=1);

namespace App\Enums;

enum Locale: string
{
    case EN = 'en';
    case TR = 'tr';

    public function label(): string
    {
        return match ($this) {
            self::EN => LangKey::LOCALE_EN->value,
            self::TR => LangKey::LOCALE_TR->value,
        };
    }
}
