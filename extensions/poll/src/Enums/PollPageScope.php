<?php

declare(strict_types=1);

namespace Extensions\Poll\Enums;

enum PollPageScope: string
{
    case ALL = 'all';
    case HOME = 'home';
    case SUBMIT = 'submit';
    case DETAIL = 'detail';
    case APPEAL = 'appeal';
    case KVKK = 'kvkk';

    public function label(): string
    {
        return match ($this) {
            self::ALL => PollLang::SCOPE_ALL->value,
            self::HOME => PollLang::SCOPE_HOME->value,
            self::SUBMIT => PollLang::SCOPE_SUBMIT->value,
            self::DETAIL => PollLang::SCOPE_DETAIL->value,
            self::APPEAL => PollLang::SCOPE_APPEAL->value,
            self::KVKK => PollLang::SCOPE_KVKK->value,
        };
    }
}
