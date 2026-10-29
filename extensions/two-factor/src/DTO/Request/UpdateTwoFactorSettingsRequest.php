<?php

declare(strict_types=1);

namespace Extensions\TwoFactor\DTO\Request;

use App\Attributes\Rule;
use App\Enums\RuleName;

final readonly class UpdateTwoFactorSettingsRequest
{
    public function __construct(
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::MAX_LENGTH, '120')]
        public string $issuer = 'CampusConfess',
        public string $require_for_admins = '0',
        #[Rule(RuleName::INTEGER)]
        public int $recovery_code_count = 8,
    ) {}
}
