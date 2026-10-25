<?php

declare(strict_types=1);

namespace Extensions\Franchise\DTO\Request;

use App\Attributes\Rule;
use App\Enums\RuleName;

final readonly class UpdateFranchiseSiteRequest
{
    public function __construct(
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::INTEGER)]
        #[Rule(RuleName::POSITIVE)]
        public int $site_id = 0,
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
    ) {}
}
