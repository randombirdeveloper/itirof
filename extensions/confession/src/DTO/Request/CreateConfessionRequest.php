<?php

declare(strict_types=1);

namespace Extensions\Confession\DTO\Request;

use App\Attributes\Rule;
use App\Enums\RuleName;

final readonly class CreateConfessionRequest
{
    public function __construct(
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::INTEGER)]
        #[Rule(RuleName::POSITIVE)]
        public int $category_id,
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::INTEGER)]
        #[Rule(RuleName::POSITIVE)]
        public int $author_role_id,
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::MIN_LENGTH, '2')]
        #[Rule(RuleName::MAX_LENGTH, '128')]
        public string $author_alias,
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::MIN_LENGTH, '5')]
        #[Rule(RuleName::MAX_LENGTH, '255')]
        public string $title,
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::MIN_LENGTH, '15')]
        #[Rule(RuleName::MAX_LENGTH, '5000')]
        public string $body,
        #[Rule(RuleName::MAX_LENGTH, '255')]
        public string $tags = '',
        #[Rule(RuleName::MAX_LENGTH, '255')]
        public string $poll_question = '',
        #[Rule(RuleName::MAX_LENGTH, '160')]
        public string $poll_option_1 = '',
        #[Rule(RuleName::MAX_LENGTH, '160')]
        public string $poll_option_2 = '',
        #[Rule(RuleName::MAX_LENGTH, '160')]
        public string $poll_option_3 = '',
        #[Rule(RuleName::MAX_LENGTH, '160')]
        public string $poll_option_4 = '',
        #[Rule(RuleName::MAX_LENGTH, '32')]
        public string $story_mood = 'warm',
    ) {}
}
