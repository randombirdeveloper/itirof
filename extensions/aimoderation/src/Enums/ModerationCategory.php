<?php

declare(strict_types=1);

namespace Extensions\Aimoderation\Enums;

enum ModerationCategory: string
{
    case SEXUAL = 'sexual';
    case SEXUAL_MINORS = 'sexual_minors';
    case HARASSMENT = 'harassment';
    case HATE = 'hate';
    case VIOLENCE = 'violence';
    case SELF_HARM = 'self_harm';
    case PERSONAL_DATA = 'personal_data';

    public function label(): string
    {
        return match ($this) {
            self::SEXUAL => AimoderationLang::CATEGORY_SEXUAL->value,
            self::SEXUAL_MINORS => AimoderationLang::CATEGORY_SEXUAL_MINORS->value,
            self::HARASSMENT => AimoderationLang::CATEGORY_HARASSMENT->value,
            self::HATE => AimoderationLang::CATEGORY_HATE->value,
            self::VIOLENCE => AimoderationLang::CATEGORY_VIOLENCE->value,
            self::SELF_HARM => AimoderationLang::CATEGORY_SELF_HARM->value,
            self::PERSONAL_DATA => AimoderationLang::CATEGORY_PERSONAL_DATA->value,
        };
    }
}
