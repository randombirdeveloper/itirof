<?php

declare(strict_types=1);

namespace Extensions\Confession\Enums;

enum CommentStatus: string
{
    case PENDING = 'pending';
    case PUBLISHED = 'published';
    case REJECTED = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::PENDING => ConfessionLang::STATUS_PENDING->value,
            self::PUBLISHED => ConfessionLang::STATUS_PUBLISHED->value,
            self::REJECTED => ConfessionLang::STATUS_REJECTED->value,
        };
    }
}
