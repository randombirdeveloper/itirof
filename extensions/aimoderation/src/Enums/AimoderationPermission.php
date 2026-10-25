<?php

declare(strict_types=1);

namespace Extensions\Aimoderation\Enums;

enum AimoderationPermission: string
{
    case VIEW = 'aimoderation.view';
    case SETTINGS = 'aimoderation.settings';

    public function label(): string
    {
        return $this->value;
    }
}
