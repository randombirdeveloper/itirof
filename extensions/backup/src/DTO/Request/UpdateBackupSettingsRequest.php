<?php

declare(strict_types=1);

namespace Extensions\Backup\DTO\Request;

use App\Attributes\Rule;
use App\Enums\RuleName;

final readonly class UpdateBackupSettingsRequest
{
    public function __construct(
        #[Rule(RuleName::INTEGER)]
        public int $retention_count = 5,
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::MAX_LENGTH, '64')]
        public string $cron_expression = '0 3 * * *',
        public string $auto_prune = '1',
    ) {}
}
