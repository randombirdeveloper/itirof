<?php

declare(strict_types=1);

namespace Extensions\Report\DTO\Request;

use App\Attributes\Rule;
use App\Enums\RuleName;

final readonly class UpdateReportSettingsRequest
{
    public function __construct(
        #[Rule(RuleName::INTEGER)]
        public int $enabled = 0,
        #[Rule(RuleName::INTEGER)]
        public int $auto_hide_threshold = 3,
    ) {}
}
