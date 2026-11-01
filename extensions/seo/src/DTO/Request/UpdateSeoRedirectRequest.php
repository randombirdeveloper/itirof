<?php

declare(strict_types=1);

namespace Extensions\Seo\DTO\Request;

use App\Attributes\Rule;
use App\Enums\RuleName;

final readonly class UpdateSeoRedirectRequest
{
    public function __construct(
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::INTEGER)]
        #[Rule(RuleName::POSITIVE)]
        public int $id = 0,
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::MAX_LENGTH, '255')]
        public string $source_path = '',
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::MAX_LENGTH, '255')]
        public string $target_url = '',
        #[Rule(RuleName::INTEGER)]
        public int $status_code = 301,
        public string $is_active = '1',
    ) {}
}
