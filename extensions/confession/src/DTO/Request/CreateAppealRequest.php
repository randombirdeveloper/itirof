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
        #[Rule(RuleName::MAX_LENGTH, '32')]
        public string $target_content_type = 'confession',
        #[Rule(RuleName::MAX_LENGTH, '32')]
        public string $urgency_level = 'normal',
        #[Rule(RuleName::MAX_LENGTH, '32')]
        public string $requested_action = 'full_removal',
        #[Rule(RuleName::MAX_LENGTH, '32')]
        public string $notification_preference = 'email_and_code',
        #[Rule(RuleName::MAX_LENGTH, '160')]
        public string $applicant_full_name = '',
        #[Rule(RuleName::MAX_LENGTH, '40')]
        public string $contact_phone = '',
        #[Rule(RuleName::MAX_LENGTH, '255')]
        public string $content_url = '',
        #[Rule(RuleName::MAX_LENGTH, '255')]
        public string $evidence_reference = '',
        #[Rule(RuleName::INTEGER)]
        public int $good_faith_declared = 1,
    ) {}
}
