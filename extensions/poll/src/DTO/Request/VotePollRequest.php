<?php

declare(strict_types=1);

namespace Extensions\Poll\DTO\Request;

use App\Attributes\Rule;
use App\Enums\RuleName;

final readonly class VotePollRequest
{
    public function __construct(
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::INTEGER)]
        #[Rule(RuleName::POSITIVE)]
        public int $poll_id,
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::INTEGER)]
        #[Rule(RuleName::POSITIVE)]
        public int $option_id,
    ) {}
}
