<?php

declare(strict_types=1);

namespace Extensions\Askbox\Entities;

use App\Attributes\Fillable;
use App\Attributes\Hidden;
use App\Attributes\Table;
use App\Entities\BaseEntity;
use Extensions\Askbox\Enums\AskboxColumn;
use Extensions\Askbox\Enums\AskboxTable;

#[Table(AskboxTable::QUESTIONS)]
#[Fillable(
    AskboxColumn::SLUG,
    AskboxColumn::QUESTION_TEXT,
    AskboxColumn::ANSWER_COUNT,
    AskboxColumn::IS_ACTIVE,
)]
#[Hidden]
final class AskboxQuestion extends BaseEntity
{
    public static function usesSoftDeletes(): bool
    {
        return false;
    }

    public static function usesOptimisticLock(): bool
    {
        return false;
    }

    public function slug(): string
    {
        $val = $this->get(AskboxColumn::SLUG);

        return is_string($val) ? $val : '';
    }

    public function questionText(): string
    {
        $val = $this->get(AskboxColumn::QUESTION_TEXT);

        return is_string($val) ? $val : '';
    }

    public function answerCount(): int
    {
        $val = $this->get(AskboxColumn::ANSWER_COUNT);

        return is_numeric($val) ? (int) $val : 0;
    }

    public function isActive(): bool
    {
        $val = $this->get(AskboxColumn::IS_ACTIVE);

        return (is_numeric($val) ? (int) $val : 0) === 1;
    }

    public function createdAt(): string
    {
        $val = $this->get(AskboxColumn::CREATED_AT);

        return is_string($val) ? $val : '';
    }
}
