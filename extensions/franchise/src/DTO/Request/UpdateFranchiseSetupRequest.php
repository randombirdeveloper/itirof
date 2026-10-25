<?php

declare(strict_types=1);

namespace Extensions\Franchise\DTO\Request;

use App\Attributes\Rule;
use App\Enums\RuleName;

final readonly class UpdateFranchiseSetupRequest
{
    public function __construct(
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::MAX_LENGTH, '120')]
        public string $root_domain = 'itirof.com',
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::MAX_LENGTH, '32')]
        public string $network_mode = 'general_hub',
        #[Rule(RuleName::MAX_LENGTH, '8')]
        public string $allow_applications = '0',
        #[Rule(RuleName::MAX_LENGTH, '500')]
        public string $reserved_subdomains = '',
    ) {}
}
