<?php

declare(strict_types=1);

namespace Extensions\Confession\DTO\Request;

use App\Attributes\Rule;
use App\Enums\RuleName;

final readonly class UpdateConfessionSettingRequest
{
    public function __construct(
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::MIN_LENGTH, '2')]
        #[Rule(RuleName::MAX_LENGTH, '128')]
        public string $key_name,
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::MAX_LENGTH, '2000')]
        public string $value_text,
        #[Rule(RuleName::MAX_LENGTH, '16')]
        public string $locale = '',
        #[Rule(RuleName::MAX_LENGTH, '64')]
        public string $group_key = 'general',
    ) {}
}
