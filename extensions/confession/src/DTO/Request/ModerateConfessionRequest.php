<?php

declare(strict_types=1);

namespace Extensions\Confession\DTO\Request;

use App\Attributes\Rule;
use App\Enums\RuleName;

final readonly class ModerateConfessionRequest
{
    public function __construct(
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::INTEGER)]
        #[Rule(RuleName::POSITIVE)]
        public int $id,
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::MIN_LENGTH, '3')]
        #[Rule(RuleName::MAX_LENGTH, '32')]
        public string $status,
        #[Rule(RuleName::MAX_LENGTH, '180')]
        public ?string $title = null,
        #[Rule(RuleName::MAX_LENGTH, '5000')]
        public ?string $body = null,
        #[Rule(RuleName::MAX_LENGTH, '80')]
        public ?string $author_alias = null,
    ) {}
}
