<?php

declare(strict_types=1);

namespace Extensions\Gamification\Repositories;

use App\Entities\EntityCollection;
use App\Enums\SortDirection;
use App\Repositories\BaseRepository;
use Extensions\Gamification\Entities\GamificationProfile;
use Extensions\Gamification\Enums\GamificationColumn;

final class GamificationProfileRepository extends BaseRepository
{
    protected function entityClass(): string
    {
        return GamificationProfile::class;
    }

    public function findById(int $id): ?GamificationProfile
    {
        $found = $this->query()->find($id);

        return $found instanceof GamificationProfile ? $found : null;
    }

    public function findTopKarma(int $limit = 25): EntityCollection
    {
        return $this->query()
            ->orderBy(GamificationColumn::KARMA_POINTS, SortDirection::DESC)
            ->limit(max(1, $limit))
            ->findAll();
    }

    public function findByAliasName(string $aliasName): ?GamificationProfile
    {
        $row = $this->query()
            ->where(GamificationColumn::ALIAS_NAME, $aliasName)
            ->first();

        return $row instanceof GamificationProfile ? $row : null;
    }

    public function save(GamificationProfile $profile): GamificationProfile
    {
        return $profile->save();
    }
}
