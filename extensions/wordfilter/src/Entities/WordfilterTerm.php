<?php

declare(strict_types=1);

namespace Extensions\Wordfilter\Entities;

use App\Attributes\Fillable;
use App\Attributes\Hidden;
use App\Attributes\Table;
use App\Entities\BaseEntity;
use Extensions\Wordfilter\Enums\WordfilterColumn;
use Extensions\Wordfilter\Enums\WordfilterTable;

#[Table(WordfilterTable::TERMS)]
#[Fillable(
    WordfilterColumn::TERM,
    WordfilterColumn::NORMALIZED_TERM,
    WordfilterColumn::MATCH_MODE,
    WordfilterColumn::IS_ACTIVE,
    WordfilterColumn::HIT_COUNT,
)]
#[Hidden]
final class WordfilterTerm extends BaseEntity
{
    public static function usesSoftDeletes(): bool
    {
        return false;
    }

    public static function usesOptimisticLock(): bool
    {
        return false;
    }

    public function term(): string
    {
        $val = $this->get(WordfilterColumn::TERM);

        return is_string($val) ? $val : '';
    }

    public function normalizedTerm(): string
    {
        $val = $this->get(WordfilterColumn::NORMALIZED_TERM);

        return is_string($val) ? $val : '';
    }

    public function matchMode(): string
    {
        $val = $this->get(WordfilterColumn::MATCH_MODE);

        return is_string($val) ? $val : 'word';
    }

    public function isActive(): bool
    {
        $val = $this->get(WordfilterColumn::IS_ACTIVE);

        return (is_numeric($val) ? (int) $val : 0) === 1;
    }

    public function hitCount(): int
    {
        $val = $this->get(WordfilterColumn::HIT_COUNT);

        return is_numeric($val) ? (int) $val : 0;
    }
}
