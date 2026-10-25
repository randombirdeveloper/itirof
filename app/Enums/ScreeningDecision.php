<?php

declare(strict_types=1);

namespace App\Enums;

enum ScreeningDecision: string
{
    case ALLOWED = 'allowed';
    case FLAGGED = 'flagged';
    case REJECTED = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::ALLOWED => LangKey::SCREENING_ALLOWED->value,
            self::FLAGGED => LangKey::SCREENING_FLAGGED->value,
            self::REJECTED => LangKey::SCREENING_REJECTED->value,
        };
    }
}
