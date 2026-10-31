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
        return $this->value;
    }
}
