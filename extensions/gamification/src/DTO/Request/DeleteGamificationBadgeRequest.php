<?php

declare(strict_types=1);

namespace Extensions\Gamification\DTO\Request;

use App\Attributes\Rule;
use App\Enums\RuleName;

final readonly class DeleteGamificationBadgeRequest
{
    public function __construct(
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::INTEGER)]
        #[Rule(RuleName::POSITIVE)]
        public int $badge_id,
    ) {}
}
