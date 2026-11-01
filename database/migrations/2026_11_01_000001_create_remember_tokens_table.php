<?php

declare(strict_types=1);

use App\Contracts\MigrationInterface;
use App\Database\SchemaBuilder;
use App\Enums\RememberTokenColumn;
use App\Enums\TableName;

return new class implements MigrationInterface {
    public function up(SchemaBuilder $schema): void
    {
        $schema->create(TableName::REMEMBER_TOKENS)
            ->id(RememberTokenColumn::ID)
            ->int(RememberTokenColumn::USER_ID)
            ->string(RememberTokenColumn::SELECTOR, 64)
            ->unique(RememberTokenColumn::SELECTOR)
            ->string(RememberTokenColumn::VALIDATOR_HASH, 128)
            ->string(RememberTokenColumn::EXPIRES_AT, 40)
            ->nullableString(RememberTokenColumn::LAST_USED_AT, 40)
            ->nullableString(RememberTokenColumn::IP_ADDRESS, 64)
            ->nullableString(RememberTokenColumn::USER_AGENT_HASH, 64)
            ->optimisticLock()
            ->timestamps()
            ->softDeletes()
            ->index(RememberTokenColumn::USER_ID)
            ->build();
    }

    public function down(SchemaBuilder $schema): void
    {
        $schema->dropIfExists(TableName::REMEMBER_TOKENS);
    }
};
