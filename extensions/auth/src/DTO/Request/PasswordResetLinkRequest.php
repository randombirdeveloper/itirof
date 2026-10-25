<?php

declare(strict_types=1);

namespace Extensions\Auth\DTO\Request;

use App\Attributes\Rule;
use App\Enums\RuleName;

final readonly class PasswordResetLinkRequest
{
    public function __construct(
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::EMAIL)]
        #[Rule(RuleName::MAX_LENGTH, '190')]
        public string $email,
    ) {}
}
