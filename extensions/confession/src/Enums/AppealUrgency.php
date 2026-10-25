<?php

declare(strict_types=1);

namespace Extensions\Confession\Enums;

enum AppealUrgency: string
{
    case NORMAL = 'normal';
    case HIGH = 'high';
    case CRITICAL = 'critical';

    public function label(): string
    {
        return match ($this) {
            self::NORMAL => ConfessionLang::APPEAL_URGENCY_NORMAL->value,
            self::HIGH => ConfessionLang::APPEAL_URGENCY_HIGH->value,
            self::CRITICAL => ConfessionLang::APPEAL_URGENCY_CRITICAL->value,
        };
    }
}
