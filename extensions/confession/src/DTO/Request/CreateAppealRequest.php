<?php

declare(strict_types=1);

namespace Extensions\Confession\DTO\Request;

use App\Attributes\Rule;
use App\Enums\RuleName;

final readonly class CreateAppealRequest
{
    public function __construct(
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::MIN_LENGTH, '2')]
        #[Rule(RuleName::MAX_LENGTH, '128')]
        public string $confession_ref,
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::MAX_LENGTH, '32')]
        public string $reason,
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::MAX_LENGTH, '32')]
        public string $applicant_type,
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::EMAIL)]
        #[Rule(RuleName::MAX_LENGTH, '190')]
        public string $contact_email,
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::MIN_LENGTH, '10')]
        #[Rule(RuleName::MAX_LENGTH, '4000')]
        public string $details,
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::INTEGER)]
        #[Rule(RuleName::POSITIVE)]
        public int $consent_given,
    ) {}
}
