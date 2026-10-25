<?php

declare(strict_types=1);

namespace Extensions\Ship\DTO\Request;

use App\Attributes\Rule;
use App\Enums\RuleName;

final readonly class UpdateShipSettingsRequest
{
    public function __construct(
        #[Rule(RuleName::INTEGER)]
        public int $enabled = 0,
        #[Rule(RuleName::INTEGER)]
        public int $require_moderation = 0,
    ) {}
}
