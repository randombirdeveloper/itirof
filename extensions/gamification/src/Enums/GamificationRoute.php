<?php

declare(strict_types=1);

namespace Extensions\Gamification\Enums;

enum GamificationRoute: string
{
    case INDEX = 'ext.gamification.index';
    case ADMIN_INDEX = 'ext.gamification.admin.index';
    case ADMIN_STORE_BADGE = 'ext.gamification.admin.store_badge';

    public function label(): string
    {
        return $this->value;
    }

    public function icon(): string
    {
        return match ($this) {
            self::INDEX, self::ADMIN_INDEX => 'fa-solid fa-trophy',
            self::ADMIN_STORE_BADGE => 'fa-solid fa-medal',
        };
    }
}
