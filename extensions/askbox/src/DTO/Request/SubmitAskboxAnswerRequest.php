<?php

declare(strict_types=1);

namespace Extensions\Askbox\DTO\Request;

use App\Attributes\Rule;
use App\Enums\RuleName;

final readonly class SubmitAskboxAnswerRequest
{
    public function __construct(
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::INTEGER)]
        public int $question_id,
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::MIN_LENGTH, '2')]
        #[Rule(RuleName::MAX_LENGTH, '80')]
        public string $author_alias,
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::MIN_LENGTH, '3')]
        #[Rule(RuleName::MAX_LENGTH, '1000')]
        public string $answer_text,
    ) {}
}
