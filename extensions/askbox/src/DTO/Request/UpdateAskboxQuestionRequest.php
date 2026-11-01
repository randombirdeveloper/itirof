<?php

declare(strict_types=1);

namespace Extensions\Askbox\DTO\Request;

use App\Attributes\Rule;
use App\Enums\RuleName;

final readonly class UpdateAskboxQuestionRequest
{
    public function __construct(
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::INTEGER)]
        #[Rule(RuleName::POSITIVE)]
        public int $question_id,
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::MIN_LENGTH, '3')]
        #[Rule(RuleName::MAX_LENGTH, '220')]
        public string $question_text,
        #[Rule(RuleName::INTEGER)]
        public int $is_active = 1,
    ) {}
}
