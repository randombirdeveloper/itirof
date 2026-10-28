<?php

declare(strict_types=1);

namespace Extensions\Poll\Enums;

enum PollRoute: string
{
    case VOTE = 'poll.vote';
    case ADMIN_INDEX = 'poll.admin.index';
    case ADMIN_STORE = 'poll.admin.store';
    case ADMIN_STATUS = 'poll.admin.status';
    case ADMIN_DELETE = 'poll.admin.delete';

    public function label(): string
    {
        return match ($this) {
            self::VOTE => PollLang::ROUTE_VOTE->value,
            self::ADMIN_INDEX => PollLang::ROUTE_ADMIN_INDEX->value,
            self::ADMIN_STORE => PollLang::ROUTE_ADMIN_STORE->value,
            self::ADMIN_STATUS => PollLang::ROUTE_ADMIN_STATUS->value,
            self::ADMIN_DELETE => PollLang::ROUTE_ADMIN_DELETE->value,
        };
    }

    public function icon(): string
    {
        return 'fa-solid fa-square-poll-vertical';
    }
}
