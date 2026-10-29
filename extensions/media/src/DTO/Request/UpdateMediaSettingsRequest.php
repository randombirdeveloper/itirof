<?php

declare(strict_types=1);

namespace Extensions\Media\DTO\Request;

use App\Attributes\Rule;
use App\Enums\RuleName;

final readonly class UpdateMediaSettingsRequest
{
    public function __construct(
        #[Rule(RuleName::INTEGER)]
        #[Rule(RuleName::POSITIVE)]
        public int $max_size_kb = 5120,
        #[Rule(RuleName::INTEGER)]
        public int $strip_exif = 1,
        #[Rule(RuleName::INTEGER)]
        public int $generate_variants = 1,
    ) {}
}
