<?php

declare(strict_types=1);

namespace Extensions\Confession\DTO\Request;

use App\Attributes\Rule;
use App\Enums\RuleName;

final readonly class CreateCommentRequest
{
    public function __construct(
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::MIN_LENGTH, '2')]
        #[Rule(RuleName::MAX_LENGTH, '128')]
        public string $author_alias,
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::MIN_LENGTH, '3')]
        #[Rule(RuleName::MAX_LENGTH, '2000')]
        public string $body,
        #[Rule(RuleName::INTEGER)]
        public int $id = 0,
        #[Rule(RuleName::INTEGER)]
        public int $parent_id = 0,
        #[Rule(RuleName::INTEGER)]
        public int $is_op_reply = 0,
        #[Rule(RuleName::MAX_LENGTH, '128')]
        public string $op_token = '',
    ) {}
}
