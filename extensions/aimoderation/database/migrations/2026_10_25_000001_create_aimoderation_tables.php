<?php

declare(strict_types=1);

use App\Contracts\MigrationInterface;
use App\Database\SchemaBuilder;
use Extensions\Aimoderation\Enums\AimoderationColumn;
use Extensions\Aimoderation\Enums\AimoderationTable;

return new class implements MigrationInterface {
    public function up(SchemaBuilder $schema): void
    {
        $schema->create(AimoderationTable::SETTINGS)
            ->id(AimoderationColumn::ID)
            ->string(AimoderationColumn::SETTING_KEY, 64)
            ->string(AimoderationColumn::SETTING_VALUE, 255)
            ->int(AimoderationColumn::VERSION, 1)
            ->timestamps()
            ->unique(AimoderationColumn::SETTING_KEY)
            ->build();

        $schema->create(AimoderationTable::VERDICTS)
            ->id(AimoderationColumn::ID)
            ->string(AimoderationColumn::CONTENT_HASH, 64)
            ->string(AimoderationColumn::PROVIDER, 32)
            ->string(AimoderationColumn::MODEL, 64)
            ->string(AimoderationColumn::DECISION, 16)
            ->string(AimoderationColumn::TOP_CATEGORY, 32)
            ->int(AimoderationColumn::MAX_SCORE, 0)
            ->text(AimoderationColumn::SCORES_JSON)
            ->int(AimoderationColumn::LATENCY_MS, 0)
            ->int(AimoderationColumn::VERSION, 1)
            ->timestamps()
            ->unique(AimoderationColumn::CONTENT_HASH, AimoderationColumn::PROVIDER)
            ->build();

        $schema->create(AimoderationTable::USAGE)
            ->id(AimoderationColumn::ID)
            ->string(AimoderationColumn::USAGE_DATE, 16)
            ->string(AimoderationColumn::PROVIDER, 32)
            ->int(AimoderationColumn::REQUEST_COUNT, 0)
            ->int(AimoderationColumn::REJECTED_COUNT, 0)
            ->int(AimoderationColumn::FLAGGED_COUNT, 0)
            ->int(AimoderationColumn::ERROR_COUNT, 0)
            ->int(AimoderationColumn::VERSION, 1)
            ->timestamps()
            ->unique(AimoderationColumn::USAGE_DATE, AimoderationColumn::PROVIDER)
            ->build();
    }

    public function down(SchemaBuilder $schema): void
    {
        $schema->dropIfExists(AimoderationTable::USAGE);
        $schema->dropIfExists(AimoderationTable::VERDICTS);
        $schema->dropIfExists(AimoderationTable::SETTINGS);
    }
};
