<?php

declare(strict_types=1);

namespace Extensions\Announcement\DTO\Request;

use App\Attributes\Rule;
use App\Enums\RuleName;

final readonly class UpdateAnnouncementStatusRequest
{
    public function __construct(
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::INTEGER)]
        #[Rule(RuleName::POSITIVE)]
        public int $announcement_id,
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::MAX_LENGTH, '32')]
        public string $status,
        #[Rule(RuleName::MAX_LENGTH, '32')]
        public string $placement = 'both',
        #[Rule(RuleName::MAX_LENGTH, '32')]
        public string $page_scope = 'all',
        #[Rule(RuleName::MAX_LENGTH, '32')]
        public string $variant = 'primary',
        #[Rule(RuleName::MAX_LENGTH, '220')]
        public ?string $title_tr = null,
        #[Rule(RuleName::MAX_LENGTH, '220')]
        public ?string $title_en = null,
        #[Rule(RuleName::MAX_LENGTH, '600')]
        public ?string $body_tr = null,
        #[Rule(RuleName::MAX_LENGTH, '600')]
        public ?string $body_en = null,
        #[Rule(RuleName::MAX_LENGTH, '64')]
        public ?string $badge_tr = null,
        #[Rule(RuleName::MAX_LENGTH, '64')]
        public ?string $badge_en = null,
        #[Rule(RuleName::MAX_LENGTH, '80')]
        public ?string $cta_label_tr = null,
        #[Rule(RuleName::MAX_LENGTH, '80')]
        public ?string $cta_label_en = null,
        #[Rule(RuleName::MAX_LENGTH, '255')]
        public ?string $cta_url_tr = null,
        #[Rule(RuleName::MAX_LENGTH, '255')]
        public ?string $cta_url_en = null,
        #[Rule(RuleName::INTEGER)]
        public ?int $is_pinned = null,
        #[Rule(RuleName::INTEGER)]
        public ?int $is_dismissible = null,
    ) {}
}
