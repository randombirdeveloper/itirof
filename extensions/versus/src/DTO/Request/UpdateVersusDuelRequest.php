<?php

declare(strict_types=1);

namespace Extensions\Versus\DTO\Request;

use App\Attributes\Rule;
use App\Enums\RuleName;

final readonly class UpdateVersusDuelRequest
{
    public function __construct(
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::INTEGER)]
        #[Rule(RuleName::POSITIVE)]
        public int $duel_id,
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::MIN_LENGTH, '3')]
        #[Rule(RuleName::MAX_LENGTH, '160')]
        public string $title,
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::MIN_LENGTH, '2')]
        #[Rule(RuleName::MAX_LENGTH, '120')]
        public string $option_a,
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::MIN_LENGTH, '2')]
        #[Rule(RuleName::MAX_LENGTH, '120')]
        public string $option_b,
        #[Rule(RuleName::INTEGER)]
        public int $is_active = 1,
    ) {}
}
