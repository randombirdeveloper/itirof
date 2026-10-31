<?php

declare(strict_types=1);

namespace Extensions\Aimoderation\DTO\Request;

use App\Attributes\Rule;
use App\Enums\RuleName;

final readonly class OverrideAimoderationVerdictRequest
{
    public function __construct(
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::INTEGER)]
        #[Rule(RuleName::POSITIVE)]
        public int $verdict_id,
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::MAX_LENGTH, '16')]
        public string $decision,
    ) {}
}
