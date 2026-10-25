<?php

declare(strict_types=1);

use App\Contracts\MigrationInterface;
use App\Database\SchemaBuilder;
use Extensions\Franchise\Enums\FranchiseColumn;
use Extensions\Franchise\Enums\FranchiseTable;

return new class implements MigrationInterface {
    public function up(SchemaBuilder $schema): void
    {
        $schema->create(FranchiseTable::SITES)
            ->id()
            ->string(FranchiseColumn::SUBDOMAIN, 64)
            ->string(FranchiseColumn::TABLE_PREFIX, 32)
            ->string(FranchiseColumn::TITLE, 160)
            ->longText(FranchiseColumn::DESCRIPTION, nullable: true)
            ->nullableInt(FranchiseColumn::OWNER_USER_ID)
            ->string(FranchiseColumn::OWNER_EMAIL, 190)
            ->string(FranchiseColumn::STATUS, 24)
            ->string(FranchiseColumn::PROVISIONING_STEP, 40)
            ->nullableString(FranchiseColumn::CLOSED_AT, 40)
            ->timestamps()
            ->optimisticLock()
            ->unique(FranchiseColumn::SUBDOMAIN)
            ->unique(FranchiseColumn::TABLE_PREFIX)
            ->index(FranchiseColumn::STATUS)
            ->build();

        $schema->create(FranchiseTable::APPLICATIONS)
            ->id()
            ->string(FranchiseColumn::SUBDOMAIN, 64)
            ->string(FranchiseColumn::TITLE, 160)
            ->string(FranchiseColumn::APPLICANT_NAME, 120)
            ->string(FranchiseColumn::APPLICANT_EMAIL, 190)
            ->longText(FranchiseColumn::MESSAGE, nullable: true)
            ->string(FranchiseColumn::STATUS, 24)
            ->string(FranchiseColumn::IP_HASH, 64)
            ->nullableInt(FranchiseColumn::REVIEWED_BY)
            ->timestamps()
            ->optimisticLock()
            ->index(FranchiseColumn::SUBDOMAIN)
            ->index(FranchiseColumn::STATUS)
            ->build();

        $schema->create(FranchiseTable::TOKENS)
            ->id()
            ->int(FranchiseColumn::SITE_ID)
            ->int(FranchiseColumn::OPERATOR_USER_ID)
            ->string(FranchiseColumn::TOKEN_HASH, 64)
            ->string(FranchiseColumn::EXPIRES_AT, 40)
            ->nullableString(FranchiseColumn::USED_AT, 40)
            ->timestamps()
            ->optimisticLock()
            ->unique(FranchiseColumn::TOKEN_HASH)
            ->index(FranchiseColumn::SITE_ID)
            ->build();

        $schema->create(FranchiseTable::SETTINGS)
            ->id()
            ->string(FranchiseColumn::SETTING_KEY, 80)
            ->longText(FranchiseColumn::SETTING_VALUE, nullable: true)
            ->timestamps()
            ->optimisticLock()
            ->unique(FranchiseColumn::SETTING_KEY)
            ->build();
    }

    public function down(SchemaBuilder $schema): void
    {
        $schema->dropIfExists(FranchiseTable::SETTINGS);
        $schema->dropIfExists(FranchiseTable::TOKENS);
        $schema->dropIfExists(FranchiseTable::APPLICATIONS);
        $schema->dropIfExists(FranchiseTable::SITES);
    }
};
