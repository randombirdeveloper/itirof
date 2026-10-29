<?php

declare(strict_types=1);

namespace Extensions\Backup\DTO\Request;

use App\Attributes\Rule;
use App\Enums\RuleName;

final readonly class CreateBackupRequest
{
    public function __construct(
        #[Rule(RuleName::MAX_LENGTH, '120')]
        public string $label = 'manual',
    ) {}
}
