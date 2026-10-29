<?php

declare(strict_types=1);

namespace Extensions\Notification\DTO\Request;

use App\Attributes\Rule;
use App\Enums\RuleName;

final readonly class UpdateNotificationPreferencesRequest
{
    public function __construct(
        #[Rule(RuleName::INTEGER)]
        public int $mute_comments = 0,
        #[Rule(RuleName::INTEGER)]
        public int $mute_reactions = 0,
        #[Rule(RuleName::INTEGER)]
        public int $mute_system = 0,
    ) {}
}

