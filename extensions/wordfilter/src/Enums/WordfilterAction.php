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
            self::REJECT => 'ext.wordfilter.action.reject',
            self::FLAG => 'ext.wordfilter.action.flag',
            self::MASK => 'ext.wordfilter.action.mask',
        };
    }
}
