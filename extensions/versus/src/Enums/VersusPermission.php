<?php

declare(strict_types=1);

namespace Extensions\Versus\Enums;

enum VersusPermission: string
{
    case VIEW = 'versus.view';
    case MANAGE = 'versus.manage';

    public function label(): string
    {
        return $this->value;
    }
}
