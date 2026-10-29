<?php

declare(strict_types=1);

namespace Extensions\TwoFactor\Enums;

enum TwoFactorPermission: string
{
    case VIEW = 'twofactor.view';
    case MANAGE = 'twofactor.manage';

    public function label(): string
    {
        return $this->value;
    }
}
