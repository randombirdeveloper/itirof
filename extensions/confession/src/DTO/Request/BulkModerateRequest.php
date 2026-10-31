<?php

declare(strict_types=1);

namespace Extensions\Confession\DTO\Request;

use App\Attributes\Rule;
use App\Enums\RuleName;

final readonly class BulkModerateRequest
{
    public function __construct(
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::MAX_LENGTH, '32')]
        public string $target_type,
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::MAX_LENGTH, '512')]
        public string $ids,
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::MAX_LENGTH, '32')]
        public string $status,
    ) {}
}
