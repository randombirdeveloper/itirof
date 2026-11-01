<?php

declare(strict_types=1);

namespace Extensions\Seo\DTO\Request;

use App\Attributes\Rule;
use App\Enums\RuleName;

final readonly class UpdateSeoMetaRuleRequest
{
    public function __construct(
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::INTEGER)]
        #[Rule(RuleName::POSITIVE)]
        public int $id = 0,
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::MAX_LENGTH, '255')]
        public string $path_pattern = '',
        #[Rule(RuleName::MAX_LENGTH, '160')]
        public string $title = '',
        #[Rule(RuleName::MAX_LENGTH, '320')]
        public string $description = '',
        #[Rule(RuleName::MAX_LENGTH, '255')]
        public string $keywords = '',
        #[Rule(RuleName::MAX_LENGTH, '64')]
        public string $robots = '',
        #[Rule(RuleName::MAX_LENGTH, '255')]
        public string $og_image = '',
        public string $is_active = '1',
    ) {}
}
