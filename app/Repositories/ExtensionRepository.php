<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Contracts\ExtensionRepositoryInterface;
use App\Entities\EntityCollection;
use App\Entities\ExtensionRecord;
use App\Enums\ExtensionColumn;
use App\Enums\ExtensionStatus;

final class ExtensionRepository extends BaseRepository implements ExtensionRepositoryInterface
{
    protected function entityClass(): string
    {
        return ExtensionRecord::class;
    }

    public function findByName(string $name): ?ExtensionRecord
    {
        $entity = $this->query()->where(ExtensionColumn::NAME, $name)->first();

        return $entity instanceof ExtensionRecord ? $entity : null;
    }

    public function findAllAttached(): EntityCollection
    {
        return $this->query()
            ->where(ExtensionColumn::STATUS, ExtensionStatus::ATTACHED)
            ->findAll();
    }

    public function save(ExtensionRecord $record): ExtensionRecord
    {
        return $record->save();
    }

    public function deleteByName(string $name): void
    {
        $this->query()
            ->withTrashed()
            ->where(ExtensionColumn::NAME, $name)
            ->forceDelete();
    }
}
