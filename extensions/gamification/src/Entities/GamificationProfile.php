<?php

declare(strict_types=1);

namespace Extensions\Gamification\Entities;

use App\Attributes\Fillable;
use App\Attributes\Hidden;
use App\Attributes\Table;
use App\Entities\BaseEntity;
use Extensions\Gamification\Enums\GamificationColumn;
use Extensions\Gamification\Enums\GamificationTable;

#[Table(GamificationTable::PROFILES)]
#[Fillable(
    GamificationColumn::ALIAS_NAME,
    GamificationColumn::KARMA_POINTS,
    GamificationColumn::STREAK_DAYS,
    GamificationColumn::BADGE_SLUG,
)]
#[Hidden]
final class GamificationProfile extends BaseEntity
{
    public static function usesSoftDeletes(): bool
    {
        return false;
    }

    public static function usesOptimisticLock(): bool
    {
        return false;
    }

    public function aliasName(): string
    {
        $val = $this->get(GamificationColumn::ALIAS_NAME);

        return is_string($val) ? $val : '';
    }

    public function karmaPoints(): int
    {
        $val = $this->get(GamificationColumn::KARMA_POINTS);

        return is_numeric($val) ? (int) $val : 0;
    }

    public function streakDays(): int
    {
        $val = $this->get(GamificationColumn::STREAK_DAYS);

        return is_numeric($val) ? (int) $val : 0;
    }

    public function badgeSlug(): string
    {
        $val = $this->get(GamificationColumn::BADGE_SLUG);

        return is_string($val) ? $val : '';
    }
}
