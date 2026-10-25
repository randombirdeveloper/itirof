<?php

declare(strict_types=1);

namespace Extensions\Poll\Enums;

enum PollPermission: string
{
    case VIEW = 'poll.view';
    case MANAGE = 'poll.manage';

    public function label(): string
    {
        return match ($this) {
            self::VIEW => PollLang::PERM_VIEW->value,
            self::MANAGE => PollLang::PERM_MANAGE->value,
        };
    }
}
