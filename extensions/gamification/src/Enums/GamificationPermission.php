<?php

declare(strict_types=1);

namespace Extensions\Gamification\Enums;

enum GamificationPermission: string
{
    case VIEW = 'gamification.view';
    case MANAGE = 'gamification.manage';

    public function label(): string
    {
        return $this->value;
    }
}
