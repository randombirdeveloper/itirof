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
        #[Rule(RuleName::MAX_LENGTH, '80')]
        public ?string $ship_nickname = null,
        #[Rule(RuleName::MAX_LENGTH, '160')]
        public ?string $note = null,
        #[Rule(RuleName::INTEGER)]
        public ?int $compatibility_score = null,
    ) {}
}
