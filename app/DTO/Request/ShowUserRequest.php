<?php

declare(strict_types=1);

namespace App\DTO\Request;

use App\Attributes\Rule;
use App\Enums\RuleName;

final readonly class ShowUserRequest
{
    public function __construct(
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::INTEGER)]
        #[Rule(RuleName::POSITIVE)]
        public int $id,
    ) {}
}
