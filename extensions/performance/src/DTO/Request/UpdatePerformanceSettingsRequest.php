<?php

declare(strict_types=1);

namespace Extensions\Performance\DTO\Request;

use App\Attributes\Rule;
use App\Enums\RuleName;

final readonly class UpdatePerformanceSettingsRequest
{
    public function __construct(
        public string $page_cache_enabled = '0',
        #[Rule(RuleName::INTEGER)]
        public int $page_cache_ttl = 3600,
        public string $speculation_rules_enabled = '0',
        #[Rule(RuleName::MAX_LENGTH, '32')]
        public string $speculation_mode = 'moderate',
        public string $web_vitals_enabled = '0',
    ) {}
}
