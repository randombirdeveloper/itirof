<?php

declare(strict_types=1);

namespace Extensions\Performance\DTO;

use App\Attributes\Rule;
use App\Enums\RuleName;

final readonly class IngestMetricRequest
{
    public function __construct(
        #[Rule(RuleName::REQUIRED)]
        public string $metric = '',
        #[Rule(RuleName::REQUIRED)]
        public string|float|int $value = 0,
        public string $rating = 'good',
        public string $path = '/',
    ) {}
}
