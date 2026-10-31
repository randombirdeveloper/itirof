<?php

declare(strict_types=1);

namespace Extensions\Gamification\Enums;

enum GamificationTable: string
{
    case BADGES = 'gm_badges';
    case PROFILES = 'gm_profiles';

    public function label(): string
    {
        return $this->value;
    }
}
