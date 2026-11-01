<?php

declare(strict_types=1);

namespace Extensions\Versus\Repositories;

use App\Repositories\BaseRepository;
use Extensions\Versus\Entities\VersusVote;
use Extensions\Versus\Enums\VersusColumn;

final class VersusVoteRepository extends BaseRepository
{
    protected function entityClass(): string
    {
        return VersusVote::class;
    }

    public function findByDuelAndVoter(int $duelId, string $voterKey): ?VersusVote
    {
        $found = $this->query()
            ->where(VersusColumn::DUEL_ID, $duelId)
            ->where(VersusColumn::VOTER_KEY, $voterKey)
            ->first();

        return $found instanceof VersusVote ? $found : null;
    }

    public function save(VersusVote $vote): VersusVote
    {
        return $vote->save();
    }

    public function deleteByDuelId(int $duelId): void
    {
        $this->query()->where(VersusColumn::DUEL_ID, $duelId)->delete();
    }
}
