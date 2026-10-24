<?php

declare(strict_types=1);

use App\Contracts\MigrationInterface;
use App\Database\SchemaBuilder;
use App\Database\TableBlueprint;
use App\Enums\PermissionColumn;
use App\Enums\PivotColumn;
use App\Enums\RoleColumn;
use App\Enums\TableName;
use App\Enums\UserColumn;

return new class implements MigrationInterface {
    public function up(SchemaBuilder $schema): void
    {
        $schema->create(TableName::USERS, static function (TableBlueprint $table): void {
            $table->id(UserColumn::ID);
            $table->string(UserColumn::NAME, 120);
            $table->string(UserColumn::EMAIL, 190)->unique(UserColumn::EMAIL);
            $table->string(UserColumn::PASSWORD_HASH, 255);
            $table->string(UserColumn::STATUS, 32);
            $table->string(UserColumn::LOCALE, 10);
            $table->nullableString(UserColumn::EMAIL_VERIFIED_AT, 40);
            $table->optimisticLock();
            $table->timestamps();
            $table->softDeletes();
        });

        $schema->create(TableName::ROLES, static function (TableBlueprint $table): void {
            $table->id(RoleColumn::ID);
            $table->string(RoleColumn::SLUG, 100)->unique(RoleColumn::SLUG);
            $table->string(RoleColumn::NAME_KEY, 150);
            $table->optimisticLock();
            $table->timestamps();
            $table->softDeletes();
        });

        $schema->create(TableName::PERMISSIONS, static function (TableBlueprint $table): void {
            $table->id(PermissionColumn::ID);
            $table->string(PermissionColumn::KEY_NAME, 150)->unique(PermissionColumn::KEY_NAME);
            $table->nullableString(PermissionColumn::EXTENSION, 100);
            $table->optimisticLock();
            $table->timestamps();
            $table->softDeletes();
        });

        $schema->create(TableName::USER_ROLES, static function (TableBlueprint $table): void {
            $table->id(PivotColumn::ID);
            $table->int(PivotColumn::USER_ID);
            $table->int(PivotColumn::ROLE_ID);
        });

        $schema->create(TableName::ROLE_PERMISSIONS, static function (TableBlueprint $table): void {
            $table->id(PivotColumn::ID);
            $table->int(PivotColumn::ROLE_ID);
            $table->int(PivotColumn::PERMISSION_ID);
        });

        $schema->create(TableName::PASSWORD_RESETS, static function (TableBlueprint $table): void {
            $table->id(PivotColumn::ID);
            $table->int(PivotColumn::USER_ID);
            $table->string('token_hash', 255);
            $table->string('expires_at', 40);
            $table->nullableString('used_at', 40);
            $table->optimisticLock();
            $table->timestamps();
            $table->softDeletes();
        });

        $schema->create(TableName::AUDIT_LOGS, static function (TableBlueprint $table): void {
            $table->id(PivotColumn::ID);
            $table->nullableInt(PivotColumn::USER_ID);
            $table->string('event', 120);
            $table->text('context_json');
            $table->nullableString('ip_address', 64);
            $table->optimisticLock();
            $table->timestamps();
            $table->softDeletes();
        });

        $schema->create(TableName::EXTENSIONS, static function (TableBlueprint $table): void {
            $table->id(PivotColumn::ID);
            $table->string('name', 100)->unique('name');
            $table->string('extension_version', 40);
            $table->string('status', 40);
            $table->optimisticLock();
            $table->timestamps();
            $table->softDeletes();
        });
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
