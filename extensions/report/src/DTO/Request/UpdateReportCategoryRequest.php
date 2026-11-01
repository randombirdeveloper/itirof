<?php

declare(strict_types=1);

namespace Extensions\Report\DTO\Request;

use App\Attributes\Rule;
use App\Enums\RuleName;

final readonly class UpdateReportCategoryRequest
{
    public function __construct(
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::INTEGER)]
        #[Rule(RuleName::POSITIVE)]
        public int $category_id,
        #[Rule(RuleName::MAX_LENGTH, '120')]
        public string $name_tr = '',
        #[Rule(RuleName::MAX_LENGTH, '120')]
        public string $name_en = '',
        #[Rule(RuleName::MAX_LENGTH, '255')]
        public string $description_tr = '',
        #[Rule(RuleName::MAX_LENGTH, '255')]
        public string $description_en = '',
        #[Rule(RuleName::INTEGER)]
        public int $severity = 3,
        #[Rule(RuleName::INTEGER)]
        public ?int $sort_order = null,
    ) {}
}
