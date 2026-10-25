<?php

declare(strict_types=1);

namespace Extensions\Wordfilter\Repositories;

use App\Entities\EntityCollection;
use App\Enums\SortDirection;
use App\Repositories\BaseRepository;
use Extensions\Wordfilter\Entities\WordfilterHit;
use Extensions\Wordfilter\Enums\WordfilterColumn;

final class WordfilterHitRepository extends BaseRepository
{
    protected function entityClass(): string
    {
        return WordfilterHit::class;
    }

    public function record(int $termId, string $contextType, string $fieldName, string $contentHash): WordfilterHit
    {
        $hit = new WordfilterHit([
            WordfilterColumn::TERM_ID->value => $termId,
            WordfilterColumn::CONTEXT_TYPE->value => substr($contextType, 0, 64),
            WordfilterColumn::FIELD_NAME->value => substr($fieldName, 0, 64),
            WordfilterColumn::CONTENT_HASH->value => substr($contentHash, 0, 64),
            WordfilterColumn::VERSION->value => 1,
        ]);

        return $hit->save();
    }

    public function findRecent(int $limit = 30): EntityCollection
    {
        return $this->query()
            ->orderBy(WordfilterColumn::ID, SortDirection::DESC)
            ->limit(max(1, $limit))
            ->findAll();
    }

    public function countAll(): int
    {
        return $this->query()->count();
    }
}
