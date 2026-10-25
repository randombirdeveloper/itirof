<?php

declare(strict_types=1);

namespace Extensions\Poll\DTO\Request;

use App\Attributes\Rule;
use App\Enums\RuleName;

final readonly class UpdatePollStatusRequest
{
    public function __construct(
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::INTEGER)]
        #[Rule(RuleName::POSITIVE)]
        public int $poll_id,
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::MAX_LENGTH, '32')]
        public string $status,
        #[Rule(RuleName::MAX_LENGTH, '32')]
        public string $placement = '',
        #[Rule(RuleName::MAX_LENGTH, '32')]
        public string $page_scope = '',
    ) {}
}
