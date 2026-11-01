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
        #[Rule(RuleName::MAX_LENGTH, '240')]
        public ?string $question_tr = null,
        #[Rule(RuleName::MAX_LENGTH, '240')]
        public ?string $question_en = null,
        #[Rule(RuleName::MAX_LENGTH, '400')]
        public ?string $description_tr = null,
        #[Rule(RuleName::MAX_LENGTH, '400')]
        public ?string $description_en = null,
        #[Rule(RuleName::MAX_LENGTH, '64')]
        public ?string $badge_tr = null,
        #[Rule(RuleName::MAX_LENGTH, '64')]
        public ?string $badge_en = null,
        #[Rule(RuleName::INTEGER)]
        public ?int $is_pinned = null,
        #[Rule(RuleName::INTEGER)]
        public ?int $allow_multiple = null,
        #[Rule(RuleName::MAX_LENGTH, '120')]
        public ?string $option_1_tr = null,
        #[Rule(RuleName::MAX_LENGTH, '120')]
        public ?string $option_1_en = null,
        #[Rule(RuleName::MAX_LENGTH, '120')]
        public ?string $option_2_tr = null,
        #[Rule(RuleName::MAX_LENGTH, '120')]
        public ?string $option_2_en = null,
        #[Rule(RuleName::MAX_LENGTH, '120')]
        public ?string $option_3_tr = null,
        #[Rule(RuleName::MAX_LENGTH, '120')]
        public ?string $option_3_en = null,
        #[Rule(RuleName::MAX_LENGTH, '120')]
        public ?string $option_4_tr = null,
        #[Rule(RuleName::MAX_LENGTH, '120')]
        public ?string $option_4_en = null,
    ) {}
}
