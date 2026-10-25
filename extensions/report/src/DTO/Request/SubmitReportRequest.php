<?php

declare(strict_types=1);

namespace Extensions\Report\DTO\Request;

use App\Attributes\Rule;
use App\Enums\RuleName;

final readonly class SubmitReportRequest
{
    public function __construct(
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::MAX_LENGTH, '32')]
        public string $target_type,
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::INTEGER)]
        #[Rule(RuleName::POSITIVE)]
        public int $target_id,
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::INTEGER)]
        #[Rule(RuleName::POSITIVE)]
        public int $category_id,
        #[Rule(RuleName::MAX_LENGTH, '600')]
        public string $details = '',
    ) {}
}
