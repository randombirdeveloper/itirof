<?php

declare(strict_types=1);

use App\Contracts\MigrationInterface;
use App\Database\SchemaBuilder;
use App\Database\TableBlueprint;
use Extensions\Notification\Enums\NotificationColumn;
use Extensions\Notification\Enums\NotificationTable;

return new class implements MigrationInterface {
    public function up(SchemaBuilder $schema): void
    {
        if (!$schema->hasTable(NotificationTable::NOTIFICATIONS)) {
            $schema->create(NotificationTable::NOTIFICATIONS, static function (TableBlueprint $table): void {
                $table->id();
                $table->foreignId(NotificationColumn::RECIPIENT_USER_ID);
                $table->string(NotificationColumn::TYPE, 48);
                $table->string(NotificationColumn::TITLE, 255);
                $table->text(NotificationColumn::BODY);
                $table->nullableString(NotificationColumn::TARGET_URL, 255);
                $table->int(NotificationColumn::IS_READ, 0);
                $table->nullableString(NotificationColumn::READ_AT, 40);
                $table->timestamps();
                $table->index(NotificationColumn::RECIPIENT_USER_ID, NotificationColumn::IS_READ);
            });
        }

        if (!$schema->hasTable(NotificationTable::PREFERENCES)) {
            $schema->create(NotificationTable::PREFERENCES, static function (TableBlueprint $table): void {
                $table->id();
                $table->foreignId(NotificationColumn::USER_ID);
                $table->int(NotificationColumn::MUTE_COMMENTS, 0);
                $table->int(NotificationColumn::MUTE_REACTIONS, 0);
                $table->int(NotificationColumn::MUTE_SYSTEM, 0);
                $table->unique(NotificationColumn::USER_ID);
            });
        }

        if (!$schema->hasTable(NotificationTable::SETTINGS)) {
            $schema->create(NotificationTable::SETTINGS, static function (TableBlueprint $table): void {
                $table->id();
                $table->string(NotificationColumn::SETTING_KEY, 64);
                $table->string(NotificationColumn::SETTING_VALUE, 255);
                $table->unique(NotificationColumn::SETTING_KEY);
            });
        }
    }

    public function down(SchemaBuilder $schema): void
    {
        $schema->dropIfExists(NotificationTable::NOTIFICATIONS);
        $schema->dropIfExists(NotificationTable::PREFERENCES);
        $schema->dropIfExists(NotificationTable::SETTINGS);
    }
};

