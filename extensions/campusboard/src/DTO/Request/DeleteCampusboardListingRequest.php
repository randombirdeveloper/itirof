<?php

declare(strict_types=1);

namespace Extensions\Campusboard\DTO\Request;

use App\Attributes\Rule;
use App\Enums\RuleName;

final readonly class DeleteCampusboardListingRequest
{
    public function __construct(
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::INTEGER)]
        #[Rule(RuleName::POSITIVE)]
        public int $listing_id,
    ) {}
}
