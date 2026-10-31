<?php

declare(strict_types=1);

namespace Extensions\Campusboard\DTO\Request;

use App\Attributes\Rule;
use App\Enums\RuleName;

final readonly class StoreCampusboardListingRequest
{
    public function __construct(
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::MIN_LENGTH, '3')]
        #[Rule(RuleName::MAX_LENGTH, '40')]
        public string $board_type,
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::MIN_LENGTH, '3')]
        #[Rule(RuleName::MAX_LENGTH, '160')]
        public string $title,
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::MIN_LENGTH, '5')]
        #[Rule(RuleName::MAX_LENGTH, '1000')]
        public string $description,
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::MIN_LENGTH, '2')]
        #[Rule(RuleName::MAX_LENGTH, '120')]
        public string $location,
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::MIN_LENGTH, '2')]
        #[Rule(RuleName::MAX_LENGTH, '80')]
        public string $author_alias,
    ) {}
}
