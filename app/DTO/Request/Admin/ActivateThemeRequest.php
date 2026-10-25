<?php

declare(strict_types=1);

namespace App\DTO\Request\Admin;

use App\Attributes\Rule;
use App\Enums\RuleName;

final readonly class ActivateThemeRequest
{
    public function __construct(
        #[Rule(RuleName::REQUIRED), Rule(RuleName::MAX_LENGTH, 64)]
        public string $theme,
        #[Rule(RuleName::MAX_LENGTH, 32)]
        public string $context = 'frontend',
    ) {}
}
