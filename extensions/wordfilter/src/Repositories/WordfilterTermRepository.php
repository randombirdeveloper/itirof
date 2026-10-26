<?php

declare(strict_types=1);

namespace Extensions\Wordfilter\Repositories;

use App\Entities\EntityCollection;
use App\Enums\SortDirection;
use App\Repositories\BaseRepository;
use Extensions\Wordfilter\Entities\WordfilterTerm;
use Extensions\Wordfilter\Enums\WordfilterColumn;

final class WordfilterTermRepository extends BaseRepository
{
    protected function entityClass(): string
    {
        return WordfilterTerm::class;
    }

    public function findById(int $id): ?WordfilterTerm
    {
        $entity = $this->query()->find($id);

        return $entity instanceof WordfilterTerm ? $entity : null;
    }

    public function findByNormalizedAndMode(string $normalized, string $mode): ?WordfilterTerm
    {
        $entity = $this->query()
            ->where(WordfilterColumn::NORMALIZED_TERM, $normalized)
            ->where(WordfilterColumn::MATCH_MODE, $mode)
            ->first();

        return $entity instanceof WordfilterTerm ? $entity : null;
    }

    public function findActive(): EntityCollection
    {
        return $this->query()
            ->where(WordfilterColumn::IS_ACTIVE, 1)
            ->orderBy(WordfilterColumn::ID, SortDirection::ASC)
            ->findAll();
    }

    public function findAllOrdered(int $limit = 200): EntityCollection
    {
        return $this->query()
            ->orderBy(WordfilterColumn::IS_ACTIVE, SortDirection::DESC)
            ->orderBy(WordfilterColumn::HIT_COUNT, SortDirection::DESC)
            ->orderBy(WordfilterColumn::ID, SortDirection::DESC)
            ->limit(max(1, $limit))
            ->findAll();
    }

    public function save(WordfilterTerm $term): WordfilterTerm
    {
        return $term->save();
    }

    public function incrementHitCount(int $id, int $delta = 1): void
    {
        if ($delta !== 0) {
            $this->query()->where(WordfilterColumn::ID, $id)->increment(WordfilterColumn::HIT_COUNT, $delta);
        }
    }

    public function deleteById(int $id): void
    {
        $this->query()->where(WordfilterColumn::ID, $id)->delete();
    }
}
