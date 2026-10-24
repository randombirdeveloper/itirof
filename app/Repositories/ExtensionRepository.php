<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Contracts\ExtensionRepositoryInterface;
use App\Entities\EntityCollection;
use App\Entities\ExtensionRecord;
use App\Enums\ExtensionColumn;
use App\Enums\ExtensionStatus;
use App\Enums\TableName;

final class ExtensionRepository extends BaseRepository implements ExtensionRepositoryInterface
{
    protected function entityClass(): string
    {
        return ExtensionRecord::class;
    }

    public function findByName(string $name): ?ExtensionRecord
    {
        $entity = ExtensionRecord::query()->where(ExtensionColumn::NAME, $name)->first();

        return $entity instanceof ExtensionRecord ? $entity : null;
    }

    public function findAllAttached(): EntityCollection
    {
        return ExtensionRecord::query()
            ->where(ExtensionColumn::STATUS, ExtensionStatus::ATTACHED)
            ->findAll();
    }

    public function save(ExtensionRecord $record): ExtensionRecord
    {
        return $record->save();
    }

    public function deleteByName(string $name): void
    {
        $this->connection->table(TableName::EXTENSIONS)
            ->where(ExtensionColumn::NAME, $name)
            ->delete();
    }
}
