<?php

declare(strict_types=1);

namespace Extensions\Askbox\Enums;

enum AskboxColumn: string
{
    case ID = 'id';
    case QUESTION_ID = 'question_id';
    case SLUG = 'slug';
    case QUESTION_TEXT = 'question_text';
    case ANSWER_TEXT = 'answer_text';
    case AUTHOR_ALIAS = 'author_alias';
    case ANSWER_COUNT = 'answer_count';
    case UPVOTE_COUNT = 'upvote_count';
    case IS_ACTIVE = 'is_active';
    case CREATED_AT = 'created_at';
    case UPDATED_AT = 'updated_at';

    public function label(): string
    {
        return $this->value;
    }
}
