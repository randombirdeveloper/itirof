<?php

declare(strict_types=1);

namespace Extensions\Confession\Enums;

enum AppealStatus: string
{
    case PENDING = 'pending';
    case REVIEWING = 'reviewing';
    case RESOLVED = 'resolved';
    case REJECTED = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::PENDING => ConfessionLang::STATUS_PENDING->value,
            self::REVIEWING => ConfessionLang::APPEAL_STATUS_REVIEWING->value,
            self::RESOLVED => ConfessionLang::APPEAL_STATUS_RESOLVED->value,
            self::REJECTED => ConfessionLang::STATUS_REJECTED->value,
        };
    }
}
