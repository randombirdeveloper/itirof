<?php

declare(strict_types=1);

namespace Extensions\Gamification\Repositories;

use App\Entities\EntityCollection;
use App\Enums\SortDirection;
use App\Repositories\BaseRepository;
use Extensions\Gamification\Entities\GamificationBadge;
use Extensions\Gamification\Enums\GamificationColumn;

final class GamificationBadgeRepository extends BaseRepository
{
    protected function entityClass(): string
    {
        return GamificationBadge::class;
    }

    public function findById(int $id): ?GamificationBadge
    {
        $found = $this->query()->find($id);

        return $found instanceof GamificationBadge ? $found : null;
    }

    public function findAllOrdered(): EntityCollection
    {
        return $this->query()
            ->orderBy(GamificationColumn::MIN_KARMA, SortDirection::ASC)
            ->findAll();
    }

    public function save(GamificationBadge $badge): GamificationBadge
    {
        return $badge->save();
    }

    public function deleteBadge(GamificationBadge $badge): void
    {
        $badge->forceDelete();
    }
}
