<?php

declare(strict_types=1);

namespace Extensions\Auth\DTO\Request;

use App\Attributes\Rule;
use App\Enums\RuleName;

final readonly class PasswordResetConfirmRequest
{
    public function __construct(
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::MIN_LENGTH, '64')]
        #[Rule(RuleName::MAX_LENGTH, '64')]
        public string $token,
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::MIN_LENGTH, '12')]
        #[Rule(RuleName::MAX_LENGTH, '255')]
        public string $password,
    ) {}
}
