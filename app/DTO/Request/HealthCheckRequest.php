<?php

declare(strict_types=1);

namespace App\DTO\Request;

use App\Attributes\Rule;
use App\Enums\Locale;
use App\Enums\RuleName;

final readonly class HealthCheckRequest
{
    public function __construct(
        #[Rule(RuleName::IN_LOCALES)]
        public Locale $locale = Locale::EN,
    ) {}
}
