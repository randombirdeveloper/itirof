<?php

declare(strict_types=1);

namespace Extensions\Confession\Repositories;

use App\Entities\EntityCollection;
use App\Enums\SortDirection;
use App\Enums\SqlOperator;
use App\Repositories\BaseRepository;
use Extensions\Confession\Entities\Confession;
use Extensions\Confession\Enums\ConfessionColumn;
use Extensions\Confession\Enums\ConfessionRelation;
use Extensions\Confession\Enums\ConfessionStatus;
use Extensions\Confession\Enums\PopularPeriod;

final class ConfessionRepository extends BaseRepository
{
    protected function entityClass(): string
    {
        return Confession::class;
    }

    public function findById(int $id): ?Confession
    {
        $entity = $this->query()
            ->with([ConfessionRelation::CATEGORY, ConfessionRelation::AUTHOR_ROLE, ConfessionRelation::TAGS])
            ->find($id);

        return $entity instanceof Confession ? $entity : null;
    }

    public function findBySlug(string $slug): ?Confession
    {
        $entity = $this->query()
            ->where(ConfessionColumn::SLUG, $slug)
            ->with([ConfessionRelation::CATEGORY, ConfessionRelation::AUTHOR_ROLE, ConfessionRelation::TAGS])
            ->first();

        return $entity instanceof Confession ? $entity : null;
    }

    public function findPublishedFeed(?int $categoryId = null, int $limit = 10, int $page = 1): array
    {
        $query = $this->query()
            ->where(ConfessionColumn::STATUS, ConfessionStatus::PUBLISHED->value)
            ->orderBy(ConfessionColumn::IS_FEATURED, SortDirection::DESC)
            ->orderBy(ConfessionColumn::ID, SortDirection::DESC)
            ->with([ConfessionRelation::CATEGORY, ConfessionRelation::AUTHOR_ROLE, ConfessionRelation::TAGS]);

        if ($categoryId !== null && $categoryId > 0) {
            $query->where(ConfessionColumn::CATEGORY_ID, $categoryId);
        }

        return $query->paginate($limit, $page);
    }

    public function findActiveStories(int $limit = 8): EntityCollection
    {
        return $this->query()
            ->where(ConfessionColumn::STATUS, ConfessionStatus::PUBLISHED->value)
            ->where(ConfessionColumn::IS_STORY, 1)
            ->orderBy(ConfessionColumn::ID, SortDirection::DESC)
            ->with([ConfessionRelation::CATEGORY, ConfessionRelation::AUTHOR_ROLE])
            ->limit(max(1, $limit))
            ->findAll();
    }

    public function findPopularByPeriod(PopularPeriod $period, int $limit = 5): EntityCollection
    {
        $query = $this->query()
            ->where(ConfessionColumn::STATUS, ConfessionStatus::PUBLISHED->value)
            ->orderBy(ConfessionColumn::UPVOTE_COUNT, SortDirection::DESC)
            ->with([ConfessionRelation::CATEGORY]);

        if ($period !== PopularPeriod::ALL) {
            $query->where(ConfessionColumn::POPULAR_PERIOD, $period->value);
        }

        return $query->limit(max(1, $limit))->findAll();
    }

    public function findRelated(int $excludeId, int $categoryId, int $limit = 3): EntityCollection
    {
        $safeLimit = max(1, $limit);
        $items = $this->query()
            ->where(ConfessionColumn::STATUS, ConfessionStatus::PUBLISHED->value)
            ->where(ConfessionColumn::CATEGORY_ID, $categoryId)
            ->where(ConfessionColumn::ID, $excludeId, SqlOperator::NEQ)
            ->orderBy(ConfessionColumn::UPVOTE_COUNT, SortDirection::DESC)
            ->with([ConfessionRelation::CATEGORY, ConfessionRelation::AUTHOR_ROLE])
            ->limit($safeLimit)
            ->findAll();

        if ($items->count() < $safeLimit) {
            $items = $this->query()
                ->where(ConfessionColumn::STATUS, ConfessionStatus::PUBLISHED->value)
                ->where(ConfessionColumn::ID, $excludeId, SqlOperator::NEQ)
                ->orderBy(ConfessionColumn::UPVOTE_COUNT, SortDirection::DESC)
                ->with([ConfessionRelation::CATEGORY, ConfessionRelation::AUTHOR_ROLE])
                ->limit($safeLimit)
                ->findAll();
        }

        return $items;
    }

    public function countByCategory(): array
    {
        return $this->query()
            ->where(ConfessionColumn::STATUS, ConfessionStatus::PUBLISHED->value)
            ->countByGroup(ConfessionColumn::CATEGORY_ID);
    }

    public function save(Confession $confession): Confession
    {
        return $confession->save();
    }
}
