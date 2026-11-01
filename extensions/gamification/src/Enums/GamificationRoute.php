<?php

declare(strict_types=1);

namespace Extensions\Gamification\Enums;

enum GamificationRoute: string
{
    case INDEX = 'ext.gamification.index';
    case ADMIN_INDEX = 'ext.gamification.admin.index';
    case ADMIN_STORE_BADGE = 'ext.gamification.admin.store_badge';
    case ADMIN_UPDATE_BADGE = 'ext.gamification.admin.update_badge';
    case ADMIN_DELETE_BADGE = 'ext.gamification.admin.delete_badge';
    case ADMIN_UPDATE_PROFILE = 'ext.gamification.admin.update_profile';

    public function label(): string
    {
        return $this->value;
    }

    public function icon(): string
    {
        return match ($this) {
            self::INDEX, self::ADMIN_INDEX => 'fa-solid fa-trophy',
            self::ADMIN_STORE_BADGE => 'fa-solid fa-medal',
            self::ADMIN_UPDATE_BADGE, self::ADMIN_UPDATE_PROFILE => 'fa-solid fa-floppy-disk',
            self::ADMIN_DELETE_BADGE => 'fa-solid fa-trash-can',
        };
    }
}
