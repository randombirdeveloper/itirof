<?php

declare(strict_types=1);

namespace App\DTO\Request\Admin;

use App\Attributes\Rule;
use App\Enums\RuleName;

final readonly class AdminResetPasswordRequest
{
    public function __construct(
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::MIN_LENGTH, '64')]
        #[Rule(RuleName::MAX_LENGTH, '64')]
        public string $token = '',
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::MIN_LENGTH, '8')]
        #[Rule(RuleName::MAX_LENGTH, '255')]
        public string $password = '',
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::MIN_LENGTH, '8')]
        #[Rule(RuleName::MAX_LENGTH, '255')]
        public string $confirm_password = '',
    ) {}
}
