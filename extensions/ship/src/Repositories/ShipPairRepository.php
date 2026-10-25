<?php

declare(strict_types=1);

namespace Extensions\Ship\Repositories;

use App\Entities\EntityCollection;
use App\Enums\SortDirection;
use App\Repositories\BaseRepository;
use Extensions\Ship\Entities\ShipPair;
use Extensions\Ship\Enums\ShipColumn;
use Extensions\Ship\Enums\ShipStatus;

final class ShipPairRepository extends BaseRepository
{
    protected function entityClass(): string
    {
        return ShipPair::class;
    }

    public function findById(int $id): ?ShipPair
    {
        $row = ShipPair::find($id);

        return $row instanceof ShipPair ? $row : null;
    }

    public function findByPair(int $maleNameId, int $femaleNameId): ?ShipPair
    {
        $row = ShipPair::where(ShipColumn::MALE_NAME_ID, $maleNameId)
            ->where(ShipColumn::FEMALE_NAME_ID, $femaleNameId)
            ->first();

        return $row instanceof ShipPair ? $row : null;
    }

    public function findApprovedLeaderboard(int $limit = 30): EntityCollection
    {
        return ShipPair::where(ShipColumn::STATUS, ShipStatus::APPROVED->value)
            ->orderBy(ShipColumn::VOTE_COUNT, SortDirection::DESC)
            ->orderBy(ShipColumn::COMPATIBILITY_SCORE, SortDirection::DESC)
            ->limit(max(1, min(100, $limit)))
            ->findAll();
    }

    public function findAllForAdmin(int $limit = 100): EntityCollection
    {
        return ShipPair::orderBy(ShipColumn::VOTE_COUNT, SortDirection::DESC)
            ->orderBy(ShipColumn::ID, SortDirection::DESC)
            ->limit(max(1, min(200, $limit)))
            ->findAll();
    }

    public function save(ShipPair $pair): ShipPair
    {
        return $pair->save();
    }
}
