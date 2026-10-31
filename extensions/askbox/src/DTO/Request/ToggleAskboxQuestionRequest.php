<?php

declare(strict_types=1);

namespace Extensions\Askbox\DTO\Request;

use App\Attributes\Rule;
use App\Enums\RuleName;

final readonly class ToggleAskboxQuestionRequest
{
    public function __construct(
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::INTEGER)]
        public int $question_id,
    ) {}
}
