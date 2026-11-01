<?php

declare(strict_types=1);

namespace Extensions\Gamification\DTO\Request;

use App\Attributes\Rule;
use App\Enums\RuleName;

final readonly class UpdateGamificationBadgeRequest
{
    public function __construct(
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::INTEGER)]
        #[Rule(RuleName::POSITIVE)]
        public int $badge_id,
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::MIN_LENGTH, '2')]
        #[Rule(RuleName::MAX_LENGTH, '120')]
        public string $title,
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::INTEGER)]
        public int $min_karma = 10,
    ) {}
}
