<?php

declare(strict_types=1);

namespace Extensions\Versus\Repositories;

use App\Entities\EntityCollection;
use App\Enums\SortDirection;
use App\Repositories\BaseRepository;
use Extensions\Versus\Entities\VersusDuel;
use Extensions\Versus\Enums\VersusColumn;

final class VersusDuelRepository extends BaseRepository
{
    protected function entityClass(): string
    {
        return VersusDuel::class;
    }

    public function findById(int $id): ?VersusDuel
    {
        $found = $this->query()->find($id);

        return $found instanceof VersusDuel ? $found : null;
    }

    public function findAllOrdered(int $limit = 30): EntityCollection
    {
        return $this->query()
            ->orderBy(VersusColumn::ID, SortDirection::DESC)
            ->limit(max(1, $limit))
            ->findAll();
    }

    public function save(VersusDuel $duel): VersusDuel
    {
        return $duel->save();
    }

    public function incrementSide(int $duelId, string $side): void
    {
        $column = $side === 'b' ? VersusColumn::VOTES_B : VersusColumn::VOTES_A;
        $this->query()->where(VersusColumn::ID, $duelId)->increment($column, 1);
    }

    public function deleteDuel(VersusDuel $duel): void
    {
        $duel->forceDelete();
    }
}
