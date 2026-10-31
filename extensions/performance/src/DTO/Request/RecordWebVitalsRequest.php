<?php

declare(strict_types=1);

namespace Extensions\Performance\DTO\Request;

use App\Attributes\Rule;
use App\Enums\RuleName;

final readonly class RecordWebVitalsRequest
{
    public function __construct(
        #[Rule(RuleName::MAX_LENGTH, '255')]
        public string $path = '/',
        #[Rule(RuleName::MAX_LENGTH, '32')]
        public string $metric = '',
        #[Rule(RuleName::MAX_LENGTH, '32')]
        public string $value = '0',
        #[Rule(RuleName::MAX_LENGTH, '32')]
        public string $rating = 'good',
        public array $metrics = [],
    ) {}
}
