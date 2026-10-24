<?php

declare(strict_types=1);

namespace Extensions\Pagebuilder\DTO\Request;

use App\Attributes\Rule;
use App\Enums\RuleName;

final readonly class StoreSlotRequest
{
    public function __construct(
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::MAX_LENGTH, '64')]
        public string $slot,
    ) {}
}
