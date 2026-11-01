<?php

declare(strict_types=1);

namespace App\DTO\Request;

use App\Attributes\Rule;
use App\Enums\RuleName;

final readonly class LoginRequest
{
    public function __construct(
        #[Rule(RuleName::MIN_LENGTH, 1), Rule(RuleName::MAX_LENGTH, 190)]
        public string $email,
        #[Rule(RuleName::MIN_LENGTH, 1), Rule(RuleName::MAX_LENGTH, 255)]
        public string $password,
        public bool $remember = false,
    ) {}
}
