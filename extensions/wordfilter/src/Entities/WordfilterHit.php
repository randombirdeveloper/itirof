<?php

declare(strict_types=1);

namespace Extensions\Wordfilter\Entities;

use App\Attributes\Fillable;
use App\Attributes\Hidden;
use App\Attributes\Table;
use App\Entities\BaseEntity;
use Extensions\Wordfilter\Enums\WordfilterColumn;
use Extensions\Wordfilter\Enums\WordfilterTable;

#[Table(WordfilterTable::HITS)]
#[Fillable(
    WordfilterColumn::TERM_ID,
    WordfilterColumn::CONTEXT_TYPE,
    WordfilterColumn::FIELD_NAME,
    WordfilterColumn::CONTENT_HASH,
)]
#[Hidden]
final class WordfilterHit extends BaseEntity
{
    public static function usesSoftDeletes(): bool
    {
        return false;
    }

    public static function usesOptimisticLock(): bool
    {
        return false;
    }

    public function termId(): int
    {
        $val = $this->get(WordfilterColumn::TERM_ID);

        return is_numeric($val) ? (int) $val : 0;
    }

    public function contextType(): string
    {
        $val = $this->get(WordfilterColumn::CONTEXT_TYPE);

        return is_string($val) ? $val : '';
    }

    public function fieldName(): string
    {
        $val = $this->get(WordfilterColumn::FIELD_NAME);

        return is_string($val) ? $val : '';
    }

    public function createdAt(): string
    {
        $val = $this->get(WordfilterColumn::CREATED_AT);

        return is_string($val) ? $val : '';
    }
}
