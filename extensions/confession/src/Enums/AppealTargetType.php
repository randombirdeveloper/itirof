<?php

declare(strict_types=1);

namespace Extensions\Confession\Enums;

enum AppealTargetType: string
{
    case CONFESSION = 'confession';
    case COMMENT = 'comment';
    case STORY = 'story';
    case POLL = 'poll';

    public function label(): string
    {
        return match ($this) {
            self::CONFESSION => ConfessionLang::APPEAL_TARGET_CONFESSION->value,
            self::COMMENT => ConfessionLang::APPEAL_TARGET_COMMENT->value,
            self::STORY => ConfessionLang::APPEAL_TARGET_STORY->value,
            self::POLL => ConfessionLang::APPEAL_TARGET_POLL->value,
        };
    }
}
