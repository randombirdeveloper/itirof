<?php

declare(strict_types=1);

namespace Extensions\Gamification\Entities;

use App\Attributes\Fillable;
use App\Attributes\Hidden;
use App\Attributes\Table;
use App\Entities\BaseEntity;
use Extensions\Gamification\Enums\GamificationColumn;
use Extensions\Gamification\Enums\GamificationTable;

#[Table(GamificationTable::BADGES)]
#[Fillable(
    GamificationColumn::SLUG,
    GamificationColumn::TITLE,
    GamificationColumn::ICON_CLASS,
    GamificationColumn::MIN_KARMA,
)]
#[Hidden]
final class GamificationBadge extends BaseEntity
{
    public static function usesSoftDeletes(): bool
    {
        return false;
    }

    public static function usesOptimisticLock(): bool
    {
        return false;
    }

    public function slug(): string
    {
        $val = $this->get(GamificationColumn::SLUG);

        return is_string($val) ? $val : '';
    }

    public function title(): string
    {
        $val = $this->get(GamificationColumn::TITLE);

        return is_string($val) ? $val : '';
    }

    public function iconClass(): string
    {
        $val = $this->get(GamificationColumn::ICON_CLASS);

        return is_string($val) ? $val : '';
    }

    public function minKarma(): int
    {
        $val = $this->get(GamificationColumn::MIN_KARMA);

        return is_numeric($val) ? (int) $val : 0;
    }
}
