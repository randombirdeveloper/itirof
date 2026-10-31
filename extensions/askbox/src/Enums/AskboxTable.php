<?php

declare(strict_types=1);

namespace Extensions\Askbox\Enums;

enum AskboxTable: string
{
    case QUESTIONS = 'ab_questions';
    case ANSWERS = 'ab_answers';

    public function label(): string
    {
        return $this->value;
    }
}
