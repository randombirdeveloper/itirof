<?php

declare(strict_types=1);

namespace Extensions\Franchise\Repositories;

use App\Enums\EntityMetadataColumn;
use App\Repositories\BaseRepository;
use Extensions\Franchise\Entities\FranchiseToken;
use Extensions\Franchise\Enums\FranchiseColumn;

final class FranchiseTokenRepository extends BaseRepository
{
    protected function entityClass(): string
    {
        return FranchiseToken::class;
    }

    public function findByHash(string $tokenHash): ?FranchiseToken
    {
        $row = $this->query()
            ->where(FranchiseColumn::TOKEN_HASH, $tokenHash)
            ->first();

        return $row instanceof FranchiseToken ? $row : null;
    }

    public function create(array $attributes): FranchiseToken
    {
        $entity = new FranchiseToken($attributes);

        return $entity->save();
    }

    public function updateAttributes(int $id, array $attributes): ?FranchiseToken
    {
        $existing = $this->find($id);
        if (!$existing instanceof FranchiseToken) {
            return null;
        }
        $existing->fill($attributes);

        return $existing->save();
    }

    public function consumeUnused(int $id, string $usedAt): bool
    {
        return $this->query()
            ->where(EntityMetadataColumn::ID, $id)
            ->whereNull(FranchiseColumn::USED_AT)
            ->update([FranchiseColumn::USED_AT->value => $usedAt]) > 0;
    }
}
