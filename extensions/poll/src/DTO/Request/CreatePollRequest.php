<?php

declare(strict_types=1);

namespace Extensions\Poll\DTO\Request;

use App\Attributes\Rule;
use App\Enums\RuleName;

final readonly class CreatePollRequest
{
    public function __construct(
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::MIN_LENGTH, '5')]
        #[Rule(RuleName::MAX_LENGTH, '240')]
        public string $question_tr,
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::MIN_LENGTH, '5')]
        #[Rule(RuleName::MAX_LENGTH, '240')]
        public string $question_en,
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::MIN_LENGTH, '1')]
        #[Rule(RuleName::MAX_LENGTH, '160')]
        public string $option_1_tr,
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::MIN_LENGTH, '1')]
        #[Rule(RuleName::MAX_LENGTH, '160')]
        public string $option_1_en,
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::MIN_LENGTH, '1')]
        #[Rule(RuleName::MAX_LENGTH, '160')]
        public string $option_2_tr,
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::MIN_LENGTH, '1')]
        #[Rule(RuleName::MAX_LENGTH, '160')]
        public string $option_2_en,
        #[Rule(RuleName::MAX_LENGTH, '160')]
        public string $option_3_tr = '',
        #[Rule(RuleName::MAX_LENGTH, '160')]
        public string $option_3_en = '',
        #[Rule(RuleName::MAX_LENGTH, '160')]
        public string $option_4_tr = '',
        #[Rule(RuleName::MAX_LENGTH, '160')]
        public string $option_4_en = '',
        #[Rule(RuleName::MAX_LENGTH, '400')]
        public string $description_tr = '',
        #[Rule(RuleName::MAX_LENGTH, '400')]
        public string $description_en = '',
        #[Rule(RuleName::MAX_LENGTH, '64')]
        public string $badge_tr = '',
        #[Rule(RuleName::MAX_LENGTH, '64')]
        public string $badge_en = '',
        #[Rule(RuleName::MAX_LENGTH, '32')]
        public string $placement = 'sidebar',
        #[Rule(RuleName::MAX_LENGTH, '32')]
        public string $page_scope = 'all',
        #[Rule(RuleName::MAX_LENGTH, '32')]
        public string $status = 'active',
        #[Rule(RuleName::INTEGER)]
        public int $allow_multiple = 0,
        #[Rule(RuleName::INTEGER)]
        public int $is_pinned = 0,
        #[Rule(RuleName::INTEGER)]
        public int $confession_id = 0,
    ) {}
}
