<?php

declare(strict_types=1);

namespace Extensions\Poll\Enums;

enum PollTable: string
{
    case POLLS = 'pl_polls';
    case POLL_TRANSLATIONS = 'pl_poll_translations';
    case POLL_OPTIONS = 'pl_poll_options';
    case POLL_OPTION_TRANSLATIONS = 'pl_poll_option_translations';
    case POLL_VOTES = 'pl_poll_votes';

    public function label(): string
    {
        return match ($this) {
            self::POLLS => PollLang::TABLE_POLLS->value,
            self::POLL_TRANSLATIONS => PollLang::TABLE_POLL_TRANSLATIONS->value,
            self::POLL_OPTIONS => PollLang::TABLE_POLL_OPTIONS->value,
            self::POLL_OPTION_TRANSLATIONS => PollLang::TABLE_POLL_OPTION_TRANSLATIONS->value,
            self::POLL_VOTES => PollLang::TABLE_POLL_VOTES->value,
        };
    }
}
