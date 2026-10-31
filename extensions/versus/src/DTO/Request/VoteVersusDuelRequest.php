<?php

declare(strict_types=1);

namespace Extensions\Versus\DTO\Request;

use App\Attributes\Rule;
use App\Enums\RuleName;

final readonly class VoteVersusDuelRequest
{
    public function __construct(
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::INTEGER)]
        public int $duel_id,
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::MAX_LENGTH, '8')]
        public string $side = 'a',
    ) {}
}
