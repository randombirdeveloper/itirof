<?php

declare(strict_types=1);

namespace Extensions\Gamification\Enums;

enum GamificationColumn: string
{
    case ID = 'id';
    case SLUG = 'slug';
    case TITLE = 'title';
    case ICON_CLASS = 'icon_class';
    case MIN_KARMA = 'min_karma';
    case ALIAS_NAME = 'alias_name';
    case KARMA_POINTS = 'karma_points';
    case STREAK_DAYS = 'streak_days';
    case BADGE_SLUG = 'badge_slug';
    case CREATED_AT = 'created_at';
    case UPDATED_AT = 'updated_at';

    public function label(): string
    {
        return $this->value;
    }
}
