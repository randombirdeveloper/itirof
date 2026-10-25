<?php

declare(strict_types=1);

namespace Extensions\Ship\DTO\Request;

use App\Attributes\Rule;
use App\Enums\RuleName;

final readonly class UpdateShipStatusRequest
{
    public function __construct(
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::INTEGER)]
        #[Rule(RuleName::POSITIVE)]
        public int $ship_id,
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::MAX_LENGTH, '24')]
        public string $status,
    ) {}
}
