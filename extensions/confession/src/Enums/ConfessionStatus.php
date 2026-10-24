<?php

declare(strict_types=1);

namespace Extensions\Confession\Enums;

enum ConfessionStatus: string
{
    case PENDING = 'pending';
    case PUBLISHED = 'published';
    case FEATURED = 'featured';
    case REJECTED = 'rejected';
    case REMOVED = 'removed';

    public function label(): string
    {
        return match ($this) {
            self::PENDING => ConfessionLang::STATUS_PENDING->value,
            self::PUBLISHED => ConfessionLang::STATUS_PUBLISHED->value,
            self::FEATURED => ConfessionLang::STATUS_FEATURED->value,
            self::REJECTED => ConfessionLang::STATUS_REJECTED->value,
            self::REMOVED => ConfessionLang::STATUS_REMOVED->value,
        };
    }
}
