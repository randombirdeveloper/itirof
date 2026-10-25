<?php

declare(strict_types=1);

namespace Extensions\Announcement\Repositories;

use App\Entities\EntityCollection;
use App\Enums\SortDirection;
use App\Repositories\BaseRepository;
use Extensions\Announcement\Entities\Announcement;
use Extensions\Announcement\Enums\AnnouncementColumn;
use Extensions\Announcement\Enums\AnnouncementPlacement;
use Extensions\Announcement\Enums\AnnouncementRelation;
use Extensions\Announcement\Enums\AnnouncementStatus;

final class AnnouncementRepository extends BaseRepository
{
    protected function entityClass(): string
    {
        return Announcement::class;
    }

    public function findById(int $id): ?Announcement
    {
        $entity = $this->query()
            ->with([AnnouncementRelation::TRANSLATIONS])
            ->find($id);

        return $entity instanceof Announcement ? $entity : null;
    }

    public function findBySlugWithTranslations(string $slug): ?Announcement
    {
        $entity = $this->query()
            ->where(AnnouncementColumn::SLUG, $slug)
            ->with([AnnouncementRelation::TRANSLATIONS])
            ->first();

        return $entity instanceof Announcement ? $entity : null;
    }

    public function findActiveByPlacement(AnnouncementPlacement $placement, int $limit = 5): EntityCollection
    {
        return $this->query()
            ->where(AnnouncementColumn::STATUS, AnnouncementStatus::ACTIVE->value)
            ->whereIn(AnnouncementColumn::PLACEMENT, [$placement->value, AnnouncementPlacement::BOTH->value])
            ->orderBy(AnnouncementColumn::IS_PINNED, SortDirection::DESC)
            ->orderBy(AnnouncementColumn::SORT_ORDER, SortDirection::ASC)
            ->orderBy(AnnouncementColumn::ID, SortDirection::DESC)
            ->limit(max(1, $limit))
            ->with([AnnouncementRelation::TRANSLATIONS])
            ->findAll();
    }

    public function findAllWithTranslations(int $limit = 50): EntityCollection
    {
        return $this->query()
            ->orderBy(AnnouncementColumn::IS_PINNED, SortDirection::DESC)
            ->orderBy(AnnouncementColumn::SORT_ORDER, SortDirection::ASC)
            ->orderBy(AnnouncementColumn::ID, SortDirection::DESC)
            ->limit(max(1, $limit))
            ->with([AnnouncementRelation::TRANSLATIONS])
            ->findAll();
    }

    public function save(Announcement $announcement): Announcement
    {
        return $announcement->save();
    }

    public function deleteById(int $id): void
    {
        $this->query()->where(AnnouncementColumn::ID, $id)->delete();
    }
}
