<?php

declare(strict_types=1);

namespace Extensions\Aimoderation\DTO\Request;

use App\Attributes\Rule;
use App\Enums\RuleName;

final readonly class TestAimoderationSampleRequest
{
    public function __construct(
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::MIN_LENGTH, '5')]
        #[Rule(RuleName::MAX_LENGTH, '1500')]
        public string $sample_text,
    ) {}
}
