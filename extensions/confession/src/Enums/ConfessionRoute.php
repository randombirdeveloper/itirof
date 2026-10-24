<?php

declare(strict_types=1);

namespace Extensions\Confession\Enums;

enum ConfessionRoute: string
{
    case HOME = 'confession.home';
    case DETAIL = 'confession.detail';
    case APPEAL = 'confession.appeal';
    case KVKK = 'confession.kvkk';
    case ACTION_STORE = 'confession.action.store';
    case ACTION_COMMENT = 'confession.action.comment';
    case ACTION_REACT = 'confession.action.react';
    case ACTION_APPEAL = 'confession.action.appeal';

    public function label(): string
    {
        return $this->value;
    }
}
