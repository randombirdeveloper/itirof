<?php

declare(strict_types=1);

namespace App\DTO\Request\Admin;

use App\Attributes\Rule;
use App\Enums\RuleName;

final readonly class ExtensionLifecycleActionRequest
{
    public function __construct(
        #[Rule(RuleName::REQUIRED), Rule(RuleName::MAX_LENGTH, 64)]
        public string $slug,
        #[Rule(RuleName::REQUIRED), Rule(RuleName::MAX_LENGTH, 32)]
        public string $operation,
    ) {}
}
