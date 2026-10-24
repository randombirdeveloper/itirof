<?php

declare(strict_types=1);

namespace Extensions\Menu\DTO\Request;

use App\Attributes\Rule;
use App\Enums\RuleName;

final readonly class StoreMenuRequest
{
    public function __construct(
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::MAX_LENGTH, '64')]
        public string $slug,
    ) {}
}
