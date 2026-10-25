<?php

declare(strict_types=1);

namespace Extensions\Poll\Enums;

enum PollStatus: string
{
    case ACTIVE = 'active';
    case CLOSED = 'closed';
    case DRAFT = 'draft';

    public function label(): string
    {
        return match ($this) {
            self::ACTIVE => PollLang::STATUS_ACTIVE->value,
            self::CLOSED => PollLang::STATUS_CLOSED->value,
            self::DRAFT => PollLang::STATUS_DRAFT->value,
        };
    }
}
