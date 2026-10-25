<?php

declare(strict_types=1);

namespace App\DTO\Request\Admin;

use App\Attributes\Rule;
use App\Enums\RuleName;

final readonly class AssignRolePermissionsRequest
{
    public function __construct(
        #[Rule(RuleName::INTEGER), Rule(RuleName::POSITIVE)]
        public int $role_id,
        #[Rule(RuleName::REQUIRED), Rule(RuleName::MAX_LENGTH, 100)]
        public string $permission_key,
    ) {}
}
