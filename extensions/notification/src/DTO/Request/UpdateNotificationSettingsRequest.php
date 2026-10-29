<?php

declare(strict_types=1);

namespace Extensions\Notification\DTO\Request;

use App\Attributes\Rule;
use App\Enums\RuleName;

final readonly class UpdateNotificationSettingsRequest
{
    public function __construct(
        #[Rule(RuleName::INTEGER)]
        public int $enabled = 1,
        #[Rule(RuleName::INTEGER)]
        #[Rule(RuleName::POSITIVE)]
        public int $poll_interval_seconds = 30,
    ) {}
}

