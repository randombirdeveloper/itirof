<?php

declare(strict_types=1);

namespace Extensions\Askbox\Entities;

use App\Attributes\Fillable;
use App\Attributes\Hidden;
use App\Attributes\Table;
use App\Entities\BaseEntity;
use Extensions\Askbox\Enums\AskboxColumn;
use Extensions\Askbox\Enums\AskboxTable;

#[Table(AskboxTable::ANSWERS)]
#[Fillable(
    AskboxColumn::QUESTION_ID,
    AskboxColumn::AUTHOR_ALIAS,
    AskboxColumn::ANSWER_TEXT,
    AskboxColumn::UPVOTE_COUNT,
)]
#[Hidden]
final class AskboxAnswer extends BaseEntity
{
    public static function usesSoftDeletes(): bool
    {
        return false;
    }

    public static function usesOptimisticLock(): bool
    {
        return false;
    }

    public function questionId(): int
    {
        $val = $this->get(AskboxColumn::QUESTION_ID);

        return is_numeric($val) ? (int) $val : 0;
    }

    public function authorAlias(): string
    {
        $val = $this->get(AskboxColumn::AUTHOR_ALIAS);

        return is_string($val) ? $val : '';
    }

    public function answerText(): string
    {
        $val = $this->get(AskboxColumn::ANSWER_TEXT);

        return is_string($val) ? $val : '';
    }

    public function upvoteCount(): int
    {
        $val = $this->get(AskboxColumn::UPVOTE_COUNT);

        return is_numeric($val) ? (int) $val : 0;
    }

    public function createdAt(): string
    {
        $val = $this->get(AskboxColumn::CREATED_AT);

        return is_string($val) ? $val : '';
    }
}
