<?php

declare(strict_types=1);

namespace Extensions\Gamification\DTO\Request;

use App\Attributes\Rule;
use App\Enums\RuleName;

final readonly class UpdateGamificationProfileRequest
{
    public function __construct(
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::INTEGER)]
        #[Rule(RuleName::POSITIVE)]
        public int $profile_id,
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::INTEGER)]
        public int $karma_points = 0,
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::INTEGER)]
        public int $streak_days = 1,
    ) {}
}
