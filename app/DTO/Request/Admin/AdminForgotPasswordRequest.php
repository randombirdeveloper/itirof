<?php

declare(strict_types=1);

namespace App\DTO\Request\Admin;

use App\Attributes\Rule;
use App\Enums\RuleName;

final readonly class AdminForgotPasswordRequest
{
    public function __construct(
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::EMAIL)]
        #[Rule(RuleName::MAX_LENGTH, '190')]
        public string $email = '',
    ) {}
}
