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
        $row = $this->query()->find($id);

        return $row instanceof ShipPair ? $row : null;
    }

    public function findByPair(int $maleNameId, int $femaleNameId): ?ShipPair
    {
        $row = $this->query()
            ->where(ShipColumn::MALE_NAME_ID, $maleNameId)
            ->where(ShipColumn::FEMALE_NAME_ID, $femaleNameId)
            ->first();

        return $row instanceof ShipPair ? $row : null;
    }

    public function findApprovedLeaderboard(int $limit = 30, string $tab = 'top'): EntityCollection
    {
        $query = $this->query()->where(ShipColumn::STATUS, ShipStatus::APPROVED->value);
        if ($tab === 'rising') {
            $query->orderBy(ShipColumn::ID, SortDirection::DESC)->orderBy(ShipColumn::VOTE_COUNT, SortDirection::DESC);
        } elseif ($tab === 'weekly') {
            $query->orderBy(ShipColumn::COMPATIBILITY_SCORE, SortDirection::DESC)->orderBy(ShipColumn::VOTE_COUNT, SortDirection::DESC);
        } else {
            $query->orderBy(ShipColumn::VOTE_COUNT, SortDirection::DESC)->orderBy(ShipColumn::COMPATIBILITY_SCORE, SortDirection::DESC);
        }

        return $query->limit(max(1, min(100, $limit)))->findAll();
    }

    public function findAllForAdmin(int $limit = 100): EntityCollection
    {
        return $this->query()
            ->orderBy(ShipColumn::VOTE_COUNT, SortDirection::DESC)
            ->orderBy(ShipColumn::ID, SortDirection::DESC)
            ->limit(max(1, min(200, $limit)))
            ->findAll();
    }

    public function incrementVoteCount(int $id, int $delta = 1): ?ShipPair
    {
        if ($delta !== 0) {
            $this->query()->where(ShipColumn::ID, $id)->increment(ShipColumn::VOTE_COUNT, $delta);
        }

        return $this->findById($id);
    }

    public function save(ShipPair $pair): ShipPair
    {
        return $pair->save();
    }

    public function deleteById(int $id): bool
    {
        return $this->query()
            ->where(ShipColumn::ID, $id)
            ->delete() > 0;
    }
}
