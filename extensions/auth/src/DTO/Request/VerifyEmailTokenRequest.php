<?php

declare(strict_types=1);

namespace Extensions\Auth\DTO\Request;

use App\Attributes\Rule;
use App\Enums\RuleName;

final readonly class VerifyEmailTokenRequest
{
    public function __construct(
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::MIN_LENGTH, '16')]
        #[Rule(RuleName::MAX_LENGTH, '512')]
        public string $token,
    ) {}
}
