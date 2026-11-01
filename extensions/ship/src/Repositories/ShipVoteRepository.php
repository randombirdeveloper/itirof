<?php

declare(strict_types=1);

namespace Extensions\Ship\Repositories;

use App\Repositories\BaseRepository;
use Extensions\Ship\Entities\ShipVote;
use Extensions\Ship\Enums\ShipColumn;

final class ShipVoteRepository extends BaseRepository
{
    protected function entityClass(): string
    {
        return ShipVote::class;
    }

    public function findExisting(int $shipId, string $voterHash): ?ShipVote
    {
        $row = ShipVote::where(ShipColumn::SHIP_ID, $shipId)
            ->where(ShipColumn::VOTER_HASH, $voterHash)
            ->first();

        return $row instanceof ShipVote ? $row : null;
    }

    public function save(ShipVote $vote): ShipVote
    {
        return $vote->save();
    }

    public function delete(ShipVote $vote): bool
    {
        return $vote->delete();
    }

    public function deleteByShipId(int $shipId): int
    {
        return $this->query()
            ->where(ShipColumn::SHIP_ID, $shipId)
            ->delete();
    }
}
