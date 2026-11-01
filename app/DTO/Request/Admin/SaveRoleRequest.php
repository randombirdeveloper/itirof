<?php

declare(strict_types=1);

namespace App\DTO\Request\Admin;

use App\Attributes\Rule;
use App\Enums\RuleName;

final readonly class SaveRoleRequest
{
    public function __construct(
        #[Rule(RuleName::REQUIRED), Rule(RuleName::MIN_LENGTH, 2), Rule(RuleName::MAX_LENGTH, 64)]
        public string $slug,
        #[Rule(RuleName::MAX_LENGTH, 120)]
        public string $name_key = '',
        public array $permissions = [],
        #[Rule(RuleName::INTEGER), Rule(RuleName::POSITIVE)]
        public ?int $role_id = null,
    ) {}
}
