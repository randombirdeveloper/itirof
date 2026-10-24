<?php

declare(strict_types=1);

namespace Extensions\Menu\DTO\Request;

use App\Attributes\Rule;
use App\Enums\RuleName;
use Extensions\Menu\Enums\MenuTargetType;

final readonly class UpdateMenuItemRequest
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
        #[Rule(RuleName::REQUIRED)]
        public MenuTargetType $target_type,
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::MAX_LENGTH, '512')]
        public string $target_value,
        public array $labels = [],
    ) {}
}
