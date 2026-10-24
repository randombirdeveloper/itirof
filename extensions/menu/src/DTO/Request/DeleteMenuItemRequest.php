<?php

declare(strict_types=1);

namespace Extensions\Menu\DTO\Request;

use App\Attributes\Rule;
use App\Enums\RuleName;

final readonly class DeleteMenuItemRequest
{
    public function __construct(
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::INTEGER)]
        #[Rule(RuleName::POSITIVE)]
        public int $id,
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::INTEGER)]
        #[Rule(RuleName::POSITIVE)]
        public int $item_id,
    ) {}
}
