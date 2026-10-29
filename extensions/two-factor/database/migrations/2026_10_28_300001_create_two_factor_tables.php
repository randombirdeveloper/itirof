<?php

declare(strict_types=1);

use App\Contracts\MigrationInterface;
use App\Database\SchemaBuilder;
use App\Database\TableBlueprint;
use App\Enums\TableName;
use App\Enums\UserColumn;
use Extensions\TwoFactor\Enums\TwoFactorColumn;
use Extensions\TwoFactor\Enums\TwoFactorTable;

return new class implements MigrationInterface {
    public function up(SchemaBuilder $schema): void
    {
        $schema->create(TwoFactorTable::SECRETS, static function (TableBlueprint $table): void {
            $table->id();
            $table->foreignId(TwoFactorColumn::USER_ID, false);
            $table->text(TwoFactorColumn::SECRET_CIPHER);
            $table->int(TwoFactorColumn::IS_CONFIRMED, 0);
            $table->int(TwoFactorColumn::LAST_USED_WINDOW, 0);
            $table->nullableString(TwoFactorColumn::CONFIRMED_AT, 40);
            $table->timestamps();
            $table->unique(TwoFactorColumn::USER_ID);
            $table->foreign(TwoFactorColumn::USER_ID, TableName::USERS, UserColumn::ID, 'CASCADE');
        });

        $schema->create(TwoFactorTable::RECOVERY_CODES, static function (TableBlueprint $table): void {
            $table->id();
            $table->foreignId(TwoFactorColumn::USER_ID, false);
            $table->string(TwoFactorColumn::CODE_HASH, 255);
            $table->int(TwoFactorColumn::IS_USED, 0);
            $table->nullableString(TwoFactorColumn::USED_AT, 40);
            $table->timestamps();
            $table->index(TwoFactorColumn::USER_ID, TwoFactorColumn::IS_USED);
            $table->foreign(TwoFactorColumn::USER_ID, TableName::USERS, UserColumn::ID, 'CASCADE');
        });

        $schema->create(TwoFactorTable::SETTINGS, static function (TableBlueprint $table): void {
            $table->id();
            $table->string(TwoFactorColumn::SETTING_KEY, 120);
            $table->text(TwoFactorColumn::SETTING_VALUE);
            $table->timestamps();
            $table->unique(TwoFactorColumn::SETTING_KEY);
        });
    }

    public function down(SchemaBuilder $schema): void
    {
        $schema->dropIfExists(TwoFactorTable::SETTINGS);
        $schema->dropIfExists(TwoFactorTable::RECOVERY_CODES);
        $schema->dropIfExists(TwoFactorTable::SECRETS);
    }
};
