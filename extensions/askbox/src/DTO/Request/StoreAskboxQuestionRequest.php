<?php

declare(strict_types=1);

namespace Extensions\Askbox\DTO\Request;

use App\Attributes\Rule;
use App\Enums\RuleName;

final readonly class StoreAskboxQuestionRequest
{
    public function __construct(
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::MIN_LENGTH, '5')]
        #[Rule(RuleName::MAX_LENGTH, '500')]
        public string $question_text,
    ) {}
}
