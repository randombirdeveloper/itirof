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
    ) {}
}
