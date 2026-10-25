<?php

declare(strict_types=1);

namespace Extensions\Auth\DTO\Request;

use App\Attributes\Rule;
use App\Enums\RuleName;

final readonly class UpdateAuthSettingsRequest
{
    public function __construct(
        #[Rule(RuleName::INTEGER)]
        public int $allow_registration = 0,
        #[Rule(RuleName::INTEGER)]
        public int $allow_login = 0,
        #[Rule(RuleName::INTEGER)]
        public int $allow_password_reset = 0,
    ) {}
}
