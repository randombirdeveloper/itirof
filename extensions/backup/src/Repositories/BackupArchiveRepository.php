<?php

declare(strict_types=1);

namespace Extensions\Backup\Repositories;

use App\Entities\EntityCollection;
use App\Enums\SortDirection;
use App\Repositories\BaseRepository;
use Extensions\Backup\Entities\BackupArchive;
use Extensions\Backup\Enums\BackupColumn;

final class BackupArchiveRepository extends BaseRepository
{
    protected function entityClass(): string
    {
        return BackupArchive::class;
    }

    public function findById(int $id): ?BackupArchive
    {
        $found = $this->query()->find($id);

        return $found instanceof BackupArchive ? $found : null;
    }

    public function findRecent(int $limit = 40): EntityCollection
    {
        return $this->query()
            ->orderBy(BackupColumn::ID, SortDirection::DESC)
            ->limit(max(1, $limit))
            ->findAll();
    }

    public function findAllNewestFirst(): EntityCollection
    {
        return $this->query()
            ->orderBy(BackupColumn::ID, SortDirection::DESC)
            ->findAll();
    }

    public function countAll(): int
    {
        return $this->query()->count();
    }

    public function save(BackupArchive $archive): BackupArchive
    {
        return $archive->save();
    }

    public function deleteArchive(BackupArchive $archive): void
    {
        $archive->delete();
    }
}
