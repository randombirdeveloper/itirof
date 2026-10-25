<?php

declare(strict_types=1);

namespace Extensions\Wordfilter\Enums;

enum WordfilterPermission: string
{
    case VIEW = 'wordfilter.view';
    case MANAGE = 'wordfilter.manage';

    public function label(): string
    {
        return $this->value;
    }
}
