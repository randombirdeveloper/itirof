<?php

declare(strict_types=1);

namespace Extensions\Wordfilter\DTO\Request;

use App\Attributes\Rule;
use App\Enums\RuleName;

final readonly class UpdateWordfilterSettingsRequest
{
    public function __construct(
        #[Rule(RuleName::INTEGER)]
        public int $enabled = 0,
        #[Rule(RuleName::INTEGER)]
        public int $reveal_term = 0,
        #[Rule(RuleName::MAX_LENGTH, '16')]
        public string $action_mode = 'reject',
    ) {}
}
