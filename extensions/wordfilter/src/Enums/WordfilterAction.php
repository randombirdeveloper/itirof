<?php

declare(strict_types=1);

namespace Extensions\Wordfilter\Enums;

enum WordfilterAction: string
{
    case REJECT = 'reject';
    case FLAG = 'flag';
    case MASK = 'mask';

    public function label(): string
    {
        return match ($this) {
            self::REJECT => WordfilterLang::ACTION_REJECT->value,
            self::FLAG => WordfilterLang::ACTION_FLAG->value,
            self::MASK => WordfilterLang::ACTION_MASK->value,
        };
    }
}
