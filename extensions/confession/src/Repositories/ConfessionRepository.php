<?php

declare(strict_types=1);

namespace Extensions\Confession\Repositories;

use App\Entities\EntityCollection;
use App\Enums\SortDirection;
use App\Enums\SqlOperator;
use App\Repositories\BaseRepository;
use Extensions\Confession\Entities\Confession;
use Extensions\Confession\Enums\ConfessionColumn;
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
            ->with(['category', 'authorRole', 'tags'])
            ->find($id);

        return $entity instanceof Confession ? $entity : null;
    }

    public function findBySlug(string $slug): ?Confession
    {
        $entity = $this->query()
            ->where(ConfessionColumn::SLUG, $slug)
            ->with(['category', 'authorRole', 'tags'])
            ->first();

        return $entity instanceof Confession ? $entity : null;
    }

    public function findPublishedFeed(?int $categoryId = null, int $limit = 10, int $page = 1): array
    {
        $query = $this->query()
            ->where(ConfessionColumn::STATUS, ConfessionStatus::PUBLISHED->value)
            ->orderBy(ConfessionColumn::IS_FEATURED, SortDirection::DESC)
            ->orderBy(ConfessionColumn::ID, SortDirection::DESC)
            ->with(['category', 'authorRole', 'tags']);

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
            ->with(['category', 'authorRole'])
            ->findAll()
            ->slice(0, max(1, $limit));
    }

    public function findPopularByPeriod(PopularPeriod $period, int $limit = 5): EntityCollection
    {
        $query = $this->query()
            ->where(ConfessionColumn::STATUS, ConfessionStatus::PUBLISHED->value)
            ->orderBy(ConfessionColumn::UPVOTE_COUNT, SortDirection::DESC)
            ->with(['category']);

        if ($period !== PopularPeriod::ALL) {
            $query->where(ConfessionColumn::POPULAR_PERIOD, $period->value);
        }

        return $query->findAll()->slice(0, max(1, $limit));
    }

    public function findRelated(int $excludeId, int $categoryId, int $limit = 3): EntityCollection
    {
        $items = $this->query()
            ->where(ConfessionColumn::STATUS, ConfessionStatus::PUBLISHED->value)
            ->where(ConfessionColumn::CATEGORY_ID, $categoryId)
            ->where(ConfessionColumn::ID, $excludeId, SqlOperator::NEQ)
            ->orderBy(ConfessionColumn::UPVOTE_COUNT, SortDirection::DESC)
            ->with(['category', 'authorRole'])
            ->findAll();

        if ($items->count() < $limit) {
            $items = $this->query()
                ->where(ConfessionColumn::STATUS, ConfessionStatus::PUBLISHED->value)
                ->where(ConfessionColumn::ID, $excludeId, SqlOperator::NEQ)
                ->orderBy(ConfessionColumn::UPVOTE_COUNT, SortDirection::DESC)
                ->with(['category', 'authorRole'])
                ->findAll();
        }

        return $items->slice(0, max(1, $limit));
    }

    public function countByCategory(): array
    {
        $published = $this->query()
            ->where(ConfessionColumn::STATUS, ConfessionStatus::PUBLISHED->value)
            ->findAll();

        $counts = [];
        foreach ($published as $confession) {
            if (!$confession instanceof Confession) {
                continue;
            }
            $catId = $confession->categoryId();
            $counts[$catId] = ($counts[$catId] ?? 0) + 1;
        }

        return $counts;
    }

    public function save(Confession $confession): Confession
    {
        return $confession->save();
    }
}
