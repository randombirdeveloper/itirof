<?php

declare(strict_types=1);

namespace Extensions\Ship\DTO\Request;

use App\Attributes\Rule;
use App\Enums\RuleName;

final readonly class CreateShipPairRequest
{
    public function __construct(
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::INTEGER)]
        #[Rule(RuleName::POSITIVE)]
        public int $male_name_id,
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::INTEGER)]
        #[Rule(RuleName::POSITIVE)]
        public int $female_name_id,
        #[Rule(RuleName::MAX_LENGTH, '160')]
        public string $note = '',
    ) {}
}
