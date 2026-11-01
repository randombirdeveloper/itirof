<?php

declare(strict_types=1);

namespace Extensions\Wordfilter\DTO\Request;

use App\Attributes\Rule;
use App\Enums\RuleName;

final readonly class UpdateWordfilterTermRequest
{
    public function __construct(
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::INTEGER)]
        #[Rule(RuleName::POSITIVE)]
        public int $term_id,
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::MAX_LENGTH, '120')]
        public string $term,
        #[Rule(RuleName::MAX_LENGTH, '24')]
        public string $match_mode = 'word',
    ) {}
}
