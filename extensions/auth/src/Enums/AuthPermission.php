<?php

declare(strict_types=1);

namespace Extensions\Auth\Enums;

enum AuthPermission: string
{
    case MANAGE = 'auth.manage';

    public function label(): string
    {
        return $this->value;
    }
}
