<?php

declare(strict_types=1);

namespace Extensions\Ship\DTO\Request;

use App\Attributes\Rule;
use App\Enums\RuleName;

final readonly class UpdateShipNameRequest
{
    public function __construct(
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::INTEGER)]
        #[Rule(RuleName::POSITIVE)]
        public int $name_id,
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::MAX_LENGTH, '80')]
        public string $name,
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::MAX_LENGTH, '16')]
        public string $gender = 'male',
        #[Rule(RuleName::INTEGER)]
        #[Rule(RuleName::POSITIVE)]
        public int $popularity_rank = 1,
    ) {}
}
