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

    public function findPublishedFeed(
        ?int $categoryId = null,
        int $limit = 10,
        int $page = 1,
        ?array $confessionIds = null,
    ): array {
        if ($confessionIds === []) {
            return [
                'items' => new EntityCollection([]),
                'total' => 0,
                'per_page' => max(1, $limit),
                'current_page' => max(1, $page),
                'last_page' => 1,
            ];
        }

        $query = $this->query()
            ->where(ConfessionColumn::STATUS, ConfessionStatus::PUBLISHED->value)
            ->orderBy(ConfessionColumn::IS_FEATURED, SortDirection::DESC)
            ->orderBy(ConfessionColumn::ID, SortDirection::DESC)
            ->with([ConfessionRelation::CATEGORY, ConfessionRelation::AUTHOR_ROLE, ConfessionRelation::TAGS]);

        if ($categoryId !== null && $categoryId > 0) {
            $query->where(ConfessionColumn::CATEGORY_ID, $categoryId);
        }
        if ($confessionIds !== null) {
            $query->whereIn(ConfessionColumn::ID, $confessionIds);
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

    public function nextSerialNumber(int $baseNumber = 8500): int
    {
        $latest = $this->query()
            ->withTrashed()
            ->orderBy(ConfessionColumn::ID, SortDirection::DESC)
            ->first();

        $maxId = $latest instanceof Confession ? ($latest->id() ?? 0) : 0;
        $totalWithTrashed = $this->query()->withTrashed()->count();
        $candidate = $baseNumber + max($maxId, $totalWithTrashed) + 1;

        for ($attempt = 0; $attempt < 20; $attempt++) {
            $exists = $this->query()
                ->withTrashed()
                ->where(ConfessionColumn::SERIAL_CODE, '#' . $candidate)
                ->first();
            if ($exists === null) {
                return $candidate;
            }
            $candidate++;
        }

        return $candidate;
    }

    public function incrementViewCount(Confession $confession): Confession
    {
        $confession->set(ConfessionColumn::VIEW_COUNT, $confession->viewCount() + 1);

        return $confession->save();
    }

    public function findRecentForAdmin(int $limit = 50, ?ConfessionStatus $status = null): EntityCollection
    {
        $query = $this->query()
            ->orderBy(ConfessionColumn::ID, SortDirection::DESC)
            ->with([ConfessionRelation::CATEGORY, ConfessionRelation::AUTHOR_ROLE, ConfessionRelation::TAGS]);

        if ($status !== null) {
            $query->where(ConfessionColumn::STATUS, $status->value);
        }

        return $query->limit(max(1, $limit))->findAll();
    }

    public function findMatchingKeywordIds(string $keyword, string $slugKeyword = ''): array
    {
        $needle = mb_strtolower(trim($keyword), 'UTF-8');
        if ($needle === '') {
            return [];
        }
        $slugNeedle = strtolower(trim($slugKeyword));
        $items = $this->query()
            ->where(ConfessionColumn::STATUS, ConfessionStatus::PUBLISHED->value)
            ->orderBy(ConfessionColumn::ID, SortDirection::DESC)
            ->limit(200)
            ->findAll();

        $matched = [];
        foreach ($items as $item) {
            if (!$item instanceof Confession || $item->id() === null) {
                continue;
            }
            $haystack = mb_strtolower(implode(' ', [
                $item->serialCode(),
                $item->slug(),
                $item->title(),
                $item->excerpt(),
                $item->body(),
                $item->authorAlias(),
            ]), 'UTF-8');

            if (mb_strpos($haystack, $needle, 0, 'UTF-8') !== false || ($slugNeedle !== '' && str_contains($haystack, $slugNeedle))) {
                $matched[] = $item->id();
            }
        }

        return $matched;
    }

    public function save(Confession $confession): Confession
    {
        return $confession->save();
    }
}
