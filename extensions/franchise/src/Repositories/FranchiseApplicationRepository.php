<?php

declare(strict_types=1);

namespace Extensions\Franchise\Repositories;

use App\Enums\EntityMetadataColumn;
use App\Enums\SortDirection;
use App\Repositories\BaseRepository;
use Extensions\Franchise\Entities\FranchiseApplication;
use Extensions\Franchise\Enums\FranchiseApplicationStatus;
use Extensions\Franchise\Enums\FranchiseColumn;

final class FranchiseApplicationRepository extends BaseRepository
{
    protected function entityClass(): string
    {
        return FranchiseApplication::class;
    }

    public function allOrdered(int $limit = 100): array
    {
        return $this->query()
            ->orderBy(EntityMetadataColumn::ID, SortDirection::DESC)
            ->limit(max(1, $limit))
            ->findAll()
            ->all();
    }

    public function hasPendingForSubdomain(string $subdomain): bool
    {
        return $this->query()
            ->where(FranchiseColumn::SUBDOMAIN, strtolower(trim($subdomain)))
            ->where(FranchiseColumn::STATUS, FranchiseApplicationStatus::PENDING->value)
            ->first() !== null;
    }

    public function create(array $attributes): FranchiseApplication
    {
        $entity = new FranchiseApplication($attributes);

        return $entity->save();
    }

    public function updateAttributes(int $id, array $attributes): ?FranchiseApplication
    {
        $existing = $this->find($id);
        if (!$existing instanceof FranchiseApplication) {
            return null;
        }
        $existing->fill($attributes);

        return $existing->save();
    }

    public function deleteById(int $id): bool
    {
        return $this->query()
            ->where(EntityMetadataColumn::ID, $id)
            ->delete() > 0;
    }
}
