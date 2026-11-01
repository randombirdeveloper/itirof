<?php

declare(strict_types=1);

namespace Extensions\Ship\Repositories;

use App\Entities\EntityCollection;
use App\Enums\EntityMetadataColumn;
use App\Enums\SortDirection;
use App\Repositories\BaseRepository;
use DateTimeImmutable;
use DateTimeZone;
use Extensions\Ship\Entities\ShipName;
use Extensions\Ship\Enums\ShipColumn;
use Extensions\Ship\Enums\ShipGender;

final class ShipNameRepository extends BaseRepository
{
    protected function entityClass(): string
    {
        return ShipName::class;
    }

    public function findById(int $id): ?ShipName
    {
        $row = $this->find($id);

        return $row instanceof ShipName ? $row : null;
    }

    public function findActiveByGender(ShipGender $gender, int $limit = 1000): EntityCollection
    {
        return $this->query()
            ->where(ShipColumn::GENDER, $gender->value)
            ->where(ShipColumn::IS_ACTIVE, 1)
            ->orderBy(ShipColumn::POPULARITY_RANK, SortDirection::ASC)
            ->limit(max(1, min(1000, $limit)))
            ->findAll();
    }

    public function findAllForAdmin(int $limit = 120): EntityCollection
    {
        return $this->query()
            ->orderBy(ShipColumn::POPULARITY_RANK, SortDirection::ASC)
            ->orderBy(ShipColumn::GENDER, SortDirection::ASC)
            ->limit(max(1, min(200, $limit)))
            ->findAll();
    }

    public function countByGender(ShipGender $gender): int
    {
        return $this->query()->where(ShipColumn::GENDER, $gender->value)->count();
    }

    public function seedCatalogIfEmpty(ShipGender $gender, array $names): void
    {
        if ($this->countByGender($gender) >= count($names)) {
            return;
        }
        $now = (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format(DATE_ATOM);
        $this->transaction(function () use ($gender, $names, $now): void {
            $rank = 1;
            foreach ($names as $rawName) {
                if (!is_string($rawName) || trim($rawName) === '') {
                    continue;
                }
                $clean = trim($rawName);
                $norm = mb_strtolower($clean, 'UTF-8');
                $this->query()->insert([
                    ShipColumn::GENDER->value => $gender->value,
                    ShipColumn::NAME->value => $clean,
                    ShipColumn::NORMALIZED_NAME->value => $norm . '-' . $rank,
                    ShipColumn::POPULARITY_RANK->value => $rank,
                    ShipColumn::IS_ACTIVE->value => 1,
                    EntityMetadataColumn::VERSION->value => 1,
                    EntityMetadataColumn::CREATED_AT->value => $now,
                    EntityMetadataColumn::UPDATED_AT->value => $now,
                ]);
                $rank++;
            }
        });
    }

    public function save(ShipName $name): ShipName
    {
        return $name->save();
    }

    public function deleteById(int $id): bool
    {
        return $this->query()
            ->where(ShipColumn::ID, $id)
            ->delete() > 0;
    }
}
