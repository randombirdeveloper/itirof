<?php

declare(strict_types=1);

use App\Contracts\MigrationInterface;
use App\Database\SchemaBuilder;
use App\Enums\AuditLogColumn;
use App\Enums\ExtensionColumn;
use App\Enums\PasswordResetColumn;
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
            ->unique(PivotColumn::USER_ID, PivotColumn::ROLE_ID)
            ->build();

        $schema->create(TableName::ROLE_PERMISSIONS)
            ->id(PivotColumn::ID)
            ->int(PivotColumn::ROLE_ID)
            ->int(PivotColumn::PERMISSION_ID)
            ->unique(PivotColumn::ROLE_ID, PivotColumn::PERMISSION_ID)
            ->build();

        $schema->create(TableName::PASSWORD_RESETS)
            ->id(PasswordResetColumn::ID)
            ->int(PasswordResetColumn::USER_ID)
            ->string(PasswordResetColumn::TOKEN_HASH, 255)
            ->unique(PasswordResetColumn::TOKEN_HASH)
            ->string(PasswordResetColumn::EXPIRES_AT, 40)
            ->nullableString(PasswordResetColumn::USED_AT, 40)
            ->optimisticLock()
            ->timestamps()
            ->softDeletes()
            ->build();

        $schema->create(TableName::AUDIT_LOGS)
            ->id(AuditLogColumn::ID)
            ->nullableInt(AuditLogColumn::USER_ID)
            ->string(AuditLogColumn::EVENT, 120)
            ->text(AuditLogColumn::CONTEXT_JSON)
            ->nullableString(AuditLogColumn::IP_ADDRESS, 64)
            ->optimisticLock()
            ->timestamps()
            ->softDeletes()
            ->index(AuditLogColumn::USER_ID)
            ->index(AuditLogColumn::EVENT)
            ->build();

        $schema->create(TableName::EXTENSIONS)
            ->id(ExtensionColumn::ID)
            ->string(ExtensionColumn::NAME, 100)
            ->unique(ExtensionColumn::NAME)
            ->string(ExtensionColumn::EXTENSION_VERSION, 40)
            ->string(ExtensionColumn::STATUS, 40)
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
