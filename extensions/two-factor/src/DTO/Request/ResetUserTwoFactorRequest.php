<?php

declare(strict_types=1);

namespace Extensions\TwoFactor\DTO\Request;

use App\Attributes\Rule;
use App\Enums\RuleName;

final readonly class ResetUserTwoFactorRequest
{
    public function __construct(
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::INTEGER)]
        public int $user_id,
    ) {}
}
