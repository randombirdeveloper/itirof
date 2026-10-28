<?php

declare(strict_types=1);

namespace Extensions\Aimoderation\DTO\Request;

use App\Attributes\Rule;
use App\Enums\RuleName;

final readonly class UpdateAimoderationSettingsRequest
{
    public function __construct(
        #[Rule(RuleName::INTEGER)]
        public int $enabled = 0,
        #[Rule(RuleName::MAX_LENGTH, '32')]
        public string $primary_provider = 'deepseek',
        #[Rule(RuleName::MAX_LENGTH, '32')]
        public string $fallback_provider = '',
        #[Rule(RuleName::MAX_LENGTH, '64')]
        public string $model = 'deepseek-chat',
        #[Rule(RuleName::INTEGER)]
        public int $reject_threshold = 70,
        #[Rule(RuleName::INTEGER)]
        public int $review_threshold = 45,
        #[Rule(RuleName::INTEGER)]
        public int $daily_cap = 2000,
        #[Rule(RuleName::INTEGER)]
        public int $timeout_seconds = 4,
        #[Rule(RuleName::MAX_LENGTH, '16')]
        public string $failure_policy = 'pending',
        #[Rule(RuleName::MAX_LENGTH, '16')]
        public string $execution_mode = 'sync',
    ) {}
}
