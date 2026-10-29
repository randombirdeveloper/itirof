<?php

declare(strict_types=1);

namespace Extensions\TwoFactor\DTO\Request;

use App\Attributes\Rule;
use App\Enums\RuleName;

final readonly class VerifyTwoFactorRequest
{
    public function __construct(
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::MAX_LENGTH, '32')]
        public string $code,
    ) {}
}
