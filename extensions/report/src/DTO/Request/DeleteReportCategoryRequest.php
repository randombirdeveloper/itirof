<?php

declare(strict_types=1);

namespace Extensions\Report\DTO\Request;

use App\Attributes\Rule;
use App\Enums\RuleName;

final readonly class DeleteReportCategoryRequest
{
    public function __construct(
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::INTEGER)]
        #[Rule(RuleName::POSITIVE)]
        public int $category_id,
    ) {}
}
