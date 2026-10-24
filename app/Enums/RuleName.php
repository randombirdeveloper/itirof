<?php

declare(strict_types=1);

namespace App\Enums;

enum RuleName: string
{
    case REQUIRED = 'required';
    case EMAIL = 'email';
    case MIN_LENGTH = 'min_length';
    case MAX_LENGTH = 'max_length';
    case IN_LOCALES = 'in_locales';
    case INTEGER = 'integer';
    case POSITIVE = 'positive';

    public function langKey(): LangKey
    {
        return match ($this) {
            self::REQUIRED => LangKey::VALIDATION_REQUIRED,
            self::EMAIL => LangKey::VALIDATION_EMAIL,
            self::MIN_LENGTH => LangKey::VALIDATION_MIN_LENGTH,
            self::MAX_LENGTH => LangKey::VALIDATION_MAX_LENGTH,
            self::IN_LOCALES => LangKey::VALIDATION_IN_LOCALES,
            self::INTEGER => LangKey::VALIDATION_INTEGER,
            self::POSITIVE => LangKey::VALIDATION_POSITIVE,
        };
    }

    public function label(): string
    {
        return $this->langKey()->value;
    }
}
