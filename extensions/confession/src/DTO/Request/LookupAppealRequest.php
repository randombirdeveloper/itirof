<?php

declare(strict_types=1);

namespace Extensions\Confession\DTO\Request;

use App\Attributes\Rule;
use App\Enums\RuleName;

final readonly class LookupAppealRequest
{
    public function __construct(
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::MIN_LENGTH, '6')]
        #[Rule(RuleName::MAX_LENGTH, '64')]
        public string $tracking_code,
    ) {}
}
