<?php

declare(strict_types=1);

namespace Extensions\Announcement\DTO\Request;

use App\Attributes\Rule;
use App\Enums\RuleName;

final readonly class CreateAnnouncementRequest
{
    public function __construct(
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::MIN_LENGTH, '3')]
        #[Rule(RuleName::MAX_LENGTH, '220')]
        public string $title_tr,
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::MIN_LENGTH, '3')]
        #[Rule(RuleName::MAX_LENGTH, '220')]
        public string $title_en,
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::MIN_LENGTH, '5')]
        #[Rule(RuleName::MAX_LENGTH, '600')]
        public string $body_tr,
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::MIN_LENGTH, '5')]
        #[Rule(RuleName::MAX_LENGTH, '600')]
        public string $body_en,
        #[Rule(RuleName::MAX_LENGTH, '64')]
        public string $badge_tr = '',
        #[Rule(RuleName::MAX_LENGTH, '64')]
        public string $badge_en = '',
        #[Rule(RuleName::MAX_LENGTH, '80')]
        public string $cta_label_tr = '',
        #[Rule(RuleName::MAX_LENGTH, '80')]
        public string $cta_label_en = '',
        #[Rule(RuleName::MAX_LENGTH, '255')]
        public string $cta_url_tr = '',
        #[Rule(RuleName::MAX_LENGTH, '255')]
        public string $cta_url_en = '',
        #[Rule(RuleName::MAX_LENGTH, '32')]
        public string $variant = 'primary',
        #[Rule(RuleName::MAX_LENGTH, '32')]
        public string $placement = 'both',
        #[Rule(RuleName::MAX_LENGTH, '32')]
        public string $page_scope = 'all',
        #[Rule(RuleName::MAX_LENGTH, '32')]
        public string $status = 'active',
        #[Rule(RuleName::INTEGER)]
        public int $is_pinned = 0,
        #[Rule(RuleName::INTEGER)]
        public int $is_dismissible = 1,
    ) {}
}
