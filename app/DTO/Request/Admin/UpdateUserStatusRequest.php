<?php

declare(strict_types=1);

namespace App\DTO\Request\Admin;

use App\Attributes\Rule;
use App\Enums\RuleName;
use App\Enums\UserStatus;

final readonly class UpdateUserStatusRequest
{
    public function __construct(
        #[Rule(RuleName::INTEGER), Rule(RuleName::POSITIVE)]
        public int $user_id,
        #[Rule(RuleName::REQUIRED)]
        public UserStatus $status,
    ) {}
}
