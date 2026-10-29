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
    private static ?array $attachedCache = null;

    protected function entityClass(): string
    {
        return ExtensionRecord::class;
    }

    public static function clearCache(): void
    {
        self::$attachedCache = null;
    }

    public function findByName(string $name): ?ExtensionRecord
    {
        $entity = $this->query()->where(ExtensionColumn::NAME, $name)->first();

        return $entity instanceof ExtensionRecord ? $entity : null;
    }

    public function findAllAttached(): EntityCollection
    {
        if (self::$attachedCache !== null) {
            return new EntityCollection(self::$attachedCache);
        }

        $collection = $this->query()
            ->where(ExtensionColumn::STATUS, ExtensionStatus::ATTACHED)
            ->findAll();

        self::$attachedCache = $collection->all();

        return $collection;
    }

    public function save(ExtensionRecord $record): ExtensionRecord
    {
        self::clearCache();

        return $record->save();
    }

    public function deleteByName(string $name): void
    {
        self::clearCache();

        $this->query()
            ->withTrashed()
            ->where(ExtensionColumn::NAME, $name)
            ->forceDelete();
    }
}
