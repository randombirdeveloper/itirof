<?php

declare(strict_types=1);

namespace Extensions\Franchise\DTO\Request;

use App\Attributes\Rule;
use App\Enums\RuleName;

final readonly class StoreFranchiseSiteRequest
{
    public function __construct(
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::MAX_LENGTH, '32')]
        public string $subdomain = '',
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::MAX_LENGTH, '160')]
        public string $title = '',
        #[Rule(RuleName::MAX_LENGTH, '1000')]
        public string $description = '',
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::EMAIL)]
        #[Rule(RuleName::MAX_LENGTH, '190')]
        public string $owner_email = '',
        #[Rule(RuleName::MAX_LENGTH, '128')]
        public string $owner_password = '',
    ) {}
}
