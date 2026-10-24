<?php

declare(strict_types=1);

namespace Extensions\Confession\DTO\Request;

use App\Attributes\Rule;
use App\Enums\RuleName;

final readonly class ToggleReactionRequest
{
    public function __construct(
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::MAX_LENGTH, '32')]
        public string $target_type,
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::INTEGER)]
        #[Rule(RuleName::POSITIVE)]
        public int $target_id,
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::MAX_LENGTH, '32')]
        public string $reaction_type = 'upvote',
    ) {}
}
