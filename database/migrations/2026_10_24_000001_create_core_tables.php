<?php

declare(strict_types=1);

use App\Contracts\MigrationInterface;
use App\Database\SchemaBuilder;
use App\Enums\PermissionColumn;
use App\Enums\PivotColumn;
use App\Enums\RoleColumn;
use App\Enums\TableName;
use App\Enums\UserColumn;

return new class implements MigrationInterface {
    public function up(SchemaBuilder $schema): void
    {
        $schema->create(TableName::USERS)
            ->id(UserColumn::ID)
            ->string(UserColumn::NAME, 120)
            ->string(UserColumn::EMAIL, 190)
            ->unique(UserColumn::EMAIL)
            ->string(UserColumn::PASSWORD_HASH, 255)
            ->string(UserColumn::STATUS, 32)
            ->string(UserColumn::LOCALE, 10)
            ->nullableString(UserColumn::EMAIL_VERIFIED_AT, 40)
            ->optimisticLock()
            ->timestamps()
            ->softDeletes()
            ->build();

        $schema->create(TableName::ROLES)
            ->id(RoleColumn::ID)
            ->string(RoleColumn::SLUG, 100)
            ->unique(RoleColumn::SLUG)
            ->string(RoleColumn::NAME_KEY, 150)
            ->optimisticLock()
            ->timestamps()
            ->softDeletes()
            ->build();

        $schema->create(TableName::PERMISSIONS)
            ->id(PermissionColumn::ID)
            ->string(PermissionColumn::KEY_NAME, 150)
            ->unique(PermissionColumn::KEY_NAME)
            ->nullableString(PermissionColumn::EXTENSION, 100)
            ->optimisticLock()
            ->timestamps()
            ->softDeletes()
            ->build();

        $schema->create(TableName::USER_ROLES)
            ->id(PivotColumn::ID)
            ->int(PivotColumn::USER_ID)
            ->int(PivotColumn::ROLE_ID)
            ->build();

        $schema->create(TableName::ROLE_PERMISSIONS)
            ->id(PivotColumn::ID)
            ->int(PivotColumn::ROLE_ID)
            ->int(PivotColumn::PERMISSION_ID)
            ->build();

        $schema->create(TableName::PASSWORD_RESETS)
            ->id(PivotColumn::ID)
            ->int(PivotColumn::USER_ID)
            ->string('token_hash', 255)
            ->string('expires_at', 40)
            ->nullableString('used_at', 40)
            ->optimisticLock()
            ->timestamps()
            ->softDeletes()
            ->build();

        $schema->create(TableName::AUDIT_LOGS)
            ->id(PivotColumn::ID)
            ->nullableInt(PivotColumn::USER_ID)
            ->string('event', 120)
            ->text('context_json')
            ->nullableString('ip_address', 64)
            ->optimisticLock()
            ->timestamps()
            ->softDeletes()
            ->build();

        $schema->create(TableName::EXTENSIONS)
            ->id(PivotColumn::ID)
            ->string('name', 100)
            ->unique('name')
            ->string('extension_version', 40)
            ->string('status', 40)
            ->optimisticLock()
            ->timestamps()
            ->softDeletes()
            ->build();
    }

    public function down(SchemaBuilder $schema): void
    {
        $schema->dropIfExists(TableName::EXTENSIONS);
        $schema->dropIfExists(TableName::AUDIT_LOGS);
        $schema->dropIfExists(TableName::PASSWORD_RESETS);
        $schema->dropIfExists(TableName::ROLE_PERMISSIONS);
        $schema->dropIfExists(TableName::USER_ROLES);
        $schema->dropIfExists(TableName::PERMISSIONS);
        $schema->dropIfExists(TableName::ROLES);
        $schema->dropIfExists(TableName::USERS);
    }
};
