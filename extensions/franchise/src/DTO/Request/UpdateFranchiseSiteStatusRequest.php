<?php

declare(strict_types=1);

namespace Extensions\Franchise\DTO\Request;

use App\Attributes\Rule;
use App\Enums\RuleName;

final readonly class UpdateFranchiseSiteStatusRequest
{
    public function __construct(
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::INTEGER)]
        #[Rule(RuleName::POSITIVE)]
        public int $site_id = 0,
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::MAX_LENGTH, '32')]
        public string $status = '',
    ) {}
}
