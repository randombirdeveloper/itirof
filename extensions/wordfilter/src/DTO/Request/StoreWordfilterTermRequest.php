<?php

declare(strict_types=1);

namespace Extensions\Wordfilter\DTO\Request;

use App\Attributes\Rule;
use App\Enums\RuleName;

final readonly class StoreWordfilterTermRequest
{
    public function __construct(
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::MIN_LENGTH, '2')]
        #[Rule(RuleName::MAX_LENGTH, '2000')]
        public string $terms,
        #[Rule(RuleName::MAX_LENGTH, '16')]
        public string $match_mode = 'word',
    ) {}
}
