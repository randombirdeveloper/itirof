<?php

declare(strict_types=1);

namespace Extensions\Announcement\DTO\Request;

use App\Attributes\Rule;
use App\Enums\RuleName;

final readonly class DeleteAnnouncementRequest
{
    public function __construct(
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::INTEGER)]
        #[Rule(RuleName::POSITIVE)]
        public int $announcement_id,
    ) {}
}
