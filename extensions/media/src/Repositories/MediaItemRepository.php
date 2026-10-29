<?php

declare(strict_types=1);

namespace Extensions\Media\Repositories;

use App\Entities\EntityCollection;
use App\Enums\SortDirection;
use App\Repositories\BaseRepository;
use Extensions\Media\Entities\MediaItem;
use Extensions\Media\Enums\MediaColumn;

final class MediaItemRepository extends BaseRepository
{
    protected function entityClass(): string
    {
        return MediaItem::class;
    }

    public function findById(int $id): ?MediaItem
    {
        $entity = $this->query()->find($id);

        return $entity instanceof MediaItem ? $entity : null;
    }

    public function findAllOrdered(int $limit = 100): EntityCollection
    {
        return $this->query()
            ->orderBy(MediaColumn::ID, SortDirection::DESC)
            ->limit(max(1, $limit))
            ->findAll();
    }

    public function save(MediaItem $item): MediaItem
    {
        return $item->save();
    }

    public function deleteById(int $id): void
    {
        $this->query()->where(MediaColumn::ID, $id)->delete();
    }
}

