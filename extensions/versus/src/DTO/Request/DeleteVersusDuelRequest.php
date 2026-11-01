<?php

declare(strict_types=1);

namespace Extensions\Versus\DTO\Request;

use App\Attributes\Rule;
use App\Enums\RuleName;

final readonly class DeleteVersusDuelRequest
{
    public function __construct(
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::INTEGER)]
        #[Rule(RuleName::POSITIVE)]
        public int $duel_id,
    ) {}
}
