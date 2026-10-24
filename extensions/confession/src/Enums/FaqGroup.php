<?php

declare(strict_types=1);

namespace Extensions\Confession\Enums;

enum FaqGroup: string
{
    case HOME = 'home';
    case APPEAL = 'appeal';
    case KVKK = 'kvkk';

    public function label(): string
    {
        return match ($this) {
            self::HOME => ConfessionLang::FAQ_GROUP_HOME->value,
            self::APPEAL => ConfessionLang::FAQ_GROUP_APPEAL->value,
            self::KVKK => ConfessionLang::FAQ_GROUP_KVKK->value,
        };
    }
}
