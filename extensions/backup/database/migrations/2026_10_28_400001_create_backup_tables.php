<?php

declare(strict_types=1);

use App\Contracts\MigrationInterface;
use App\Database\SchemaBuilder;
use App\Database\TableBlueprint;
use Extensions\Backup\Enums\BackupColumn;
use Extensions\Backup\Enums\BackupTable;

return new class implements MigrationInterface {
    public function up(SchemaBuilder $schema): void
    {
        $schema->create(BackupTable::ARCHIVES, static function (TableBlueprint $table): void {
            $table->id();
            $table->string(BackupColumn::FILENAME, 180);
            $table->string(BackupColumn::LABEL, 120);
            $table->int(BackupColumn::SIZE_BYTES, 0);
            $table->string(BackupColumn::CHECKSUM_SHA256, 64);
            $table->int(BackupColumn::RECORD_COUNT, 0);
            $table->nullableInt(BackupColumn::CREATED_BY);
            $table->timestamps();
            $table->unique(BackupColumn::FILENAME);
        });

        $schema->create(BackupTable::SETTINGS, static function (TableBlueprint $table): void {
            $table->id();
            $table->string(BackupColumn::SETTING_KEY, 120);
            $table->text(BackupColumn::SETTING_VALUE);
            $table->timestamps();
            $table->unique(BackupColumn::SETTING_KEY);
        });
    }

    public function down(SchemaBuilder $schema): void
    {
        $schema->dropIfExists(BackupTable::SETTINGS);
        $schema->dropIfExists(BackupTable::ARCHIVES);
    }
};
