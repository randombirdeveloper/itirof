<?php

declare(strict_types=1);

namespace Extensions\Franchise\Repositories;

use App\Enums\EntityMetadataColumn;
use App\Enums\SortDirection;
use App\Repositories\BaseRepository;
use Extensions\Franchise\Entities\FranchiseSite;
use Extensions\Franchise\Enums\FranchiseColumn;
use Extensions\Franchise\Enums\FranchiseSiteStatus;

final class FranchiseSiteRepository extends BaseRepository
{
    protected function entityClass(): string
    {
        return FranchiseSite::class;
    }

    public function findBySubdomain(string $subdomain): ?FranchiseSite
    {
        $row = $this->query()
            ->where(FranchiseColumn::SUBDOMAIN, strtolower(trim($subdomain)))
            ->first();

        return $row instanceof FranchiseSite ? $row : null;
    }

    public function allOrdered(int $limit = 100): array
    {
        return $this->query()
            ->orderBy(EntityMetadataColumn::ID, SortDirection::DESC)
            ->limit(max(1, $limit))
            ->findAll()
            ->all();
    }

    public function findActiveOrdered(int $limit = 100): array
    {
        return $this->query()
            ->where(FranchiseColumn::STATUS, FranchiseSiteStatus::ACTIVE->value)
            ->orderBy(FranchiseColumn::TITLE, SortDirection::ASC)
            ->limit(max(1, $limit))
            ->findAll()
            ->all();
    }

    public function create(array $attributes): FranchiseSite
    {
        $entity = new FranchiseSite($attributes);

        return $entity->save();
    }

    public function updateAttributes(int $id, array $attributes): ?FranchiseSite
    {
        $existing = $this->find($id);
        if (!$existing instanceof FranchiseSite) {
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
