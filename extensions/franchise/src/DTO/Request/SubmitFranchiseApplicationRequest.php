<?php

declare(strict_types=1);

namespace Extensions\Franchise\DTO\Request;

use App\Attributes\Rule;
use App\Enums\RuleName;

final readonly class SubmitFranchiseApplicationRequest
{
    public function __construct(
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::MAX_LENGTH, '32')]
        public string $subdomain = '',
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::MAX_LENGTH, '160')]
        public string $title = '',
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::MAX_LENGTH, '120')]
        public string $applicant_name = '',
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::EMAIL)]
        #[Rule(RuleName::MAX_LENGTH, '190')]
        public string $applicant_email = '',
        #[Rule(RuleName::MAX_LENGTH, '1000')]
        public string $message = '',
    ) {}
}
