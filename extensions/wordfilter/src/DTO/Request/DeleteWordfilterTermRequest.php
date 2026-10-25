<?php

declare(strict_types=1);

namespace Extensions\Wordfilter\DTO\Request;

use App\Attributes\Rule;
use App\Enums\RuleName;

final readonly class DeleteWordfilterTermRequest
{
    public function __construct(
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::INTEGER)]
        #[Rule(RuleName::POSITIVE)]
        public int $term_id,
    ) {}
}
