<?php

declare(strict_types=1);

namespace Extensions\Notification\DTO\Request;

use App\Attributes\Rule;
use App\Enums\RuleName;

final readonly class BroadcastNotificationRequest
{
    public function __construct(
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::MIN_LENGTH, '2')]
        #[Rule(RuleName::MAX_LENGTH, '255')]
        public string $title,
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::MIN_LENGTH, '2')]
        #[Rule(RuleName::MAX_LENGTH, '1000')]
        public string $body,
        #[Rule(RuleName::INTEGER)]
        public int $recipient_user_id = 0,
        #[Rule(RuleName::MAX_LENGTH, '255')]
        public string $target_url = '',
    ) {}
}

