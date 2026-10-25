<?php

declare(strict_types=1);

namespace Extensions\Poll\Enums;

enum PollPlacement: string
{
    case SIDEBAR = 'sidebar';
    case FORUM = 'forum';
    case BOTH = 'both';

    public function label(): string
    {
        return match ($this) {
            self::SIDEBAR => PollLang::PLACEMENT_SIDEBAR->value,
            self::FORUM => PollLang::PLACEMENT_FORUM->value,
            self::BOTH => PollLang::PLACEMENT_BOTH->value,
        };
    }
}
