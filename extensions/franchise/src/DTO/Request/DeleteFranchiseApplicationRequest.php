<?php

declare(strict_types=1);

namespace Extensions\Franchise\DTO\Request;

use App\Attributes\Rule;
use App\Enums\RuleName;

final readonly class DeleteFranchiseApplicationRequest
{
    public function __construct(
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::INTEGER)]
        #[Rule(RuleName::POSITIVE)]
        public int $application_id = 0,
    ) {}
}
