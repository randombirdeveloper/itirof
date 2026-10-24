<?php

declare(strict_types=1);

namespace Extensions\Pagebuilder\DTO\Request;

use App\Attributes\Rule;
use App\Enums\RuleName;

final readonly class UpdateNodePropsRequest
{
    public function __construct(
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::INTEGER)]
        #[Rule(RuleName::POSITIVE)]
        public int $id,
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::MAX_LENGTH, '64')]
        public string $nodeId,
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::INTEGER)]
        #[Rule(RuleName::POSITIVE)]
        public int $version,
        public array $props = [],
    ) {}
}
