<?php

declare(strict_types=1);

use App\Contracts\MigrationInterface;
use App\Database\SchemaBuilder;
use App\Database\TableBlueprint;
use Extensions\Media\Enums\MediaColumn;
use Extensions\Media\Enums\MediaTable;

return new class implements MigrationInterface {
    public function up(SchemaBuilder $schema): void
    {
        if (!$schema->hasTable(MediaTable::ITEMS)) {
            $schema->create(MediaTable::ITEMS, static function (TableBlueprint $table): void {
                $table->id();
                $table->string(MediaColumn::UUID, 36);
                $table->string(MediaColumn::FILENAME, 255);
                $table->string(MediaColumn::ORIGINAL_NAME, 255);
                $table->string(MediaColumn::MIME_TYPE, 80);
                $table->int(MediaColumn::SIZE_BYTES, 0);
                $table->nullableInt(MediaColumn::WIDTH);
                $table->nullableInt(MediaColumn::HEIGHT);
                $table->string(MediaColumn::SHA256_HASH, 64);
                $table->foreignId(MediaColumn::UPLOADED_BY, true);
                $table->timestamps();
                $table->unique(MediaColumn::UUID);
                $table->index(MediaColumn::SHA256_HASH);
            });
        }

        if (!$schema->hasTable(MediaTable::ITEM_TRANSLATIONS)) {
            $schema->create(MediaTable::ITEM_TRANSLATIONS, static function (TableBlueprint $table): void {
                $table->id();
                $table->foreignId(MediaColumn::MEDIA_ITEM_ID);
                $table->string(MediaColumn::LOCALE, 8);
                $table->string(MediaColumn::ALT_TEXT, 255);
                $table->string(MediaColumn::CAPTION, 500);
                $table->unique(MediaColumn::MEDIA_ITEM_ID, MediaColumn::LOCALE);
                $table->foreign(MediaColumn::MEDIA_ITEM_ID, MediaTable::ITEMS, MediaColumn::ID, 'CASCADE');
            });
        }

        if (!$schema->hasTable(MediaTable::VARIANTS)) {
            $schema->create(MediaTable::VARIANTS, static function (TableBlueprint $table): void {
                $table->id();
                $table->foreignId(MediaColumn::MEDIA_ITEM_ID);
                $table->string(MediaColumn::VARIANT_KEY, 32);
                $table->string(MediaColumn::FILENAME, 255);
                $table->string(MediaColumn::MIME_TYPE, 80);
                $table->int(MediaColumn::WIDTH, 0);
                $table->int(MediaColumn::HEIGHT, 0);
                $table->int(MediaColumn::SIZE_BYTES, 0);
                $table->unique(MediaColumn::MEDIA_ITEM_ID, MediaColumn::VARIANT_KEY);
                $table->foreign(MediaColumn::MEDIA_ITEM_ID, MediaTable::ITEMS, MediaColumn::ID, 'CASCADE');
            });
        }

        if (!$schema->hasTable(MediaTable::SETTINGS)) {
            $schema->create(MediaTable::SETTINGS, static function (TableBlueprint $table): void {
                $table->id();
                $table->string(MediaColumn::SETTING_KEY, 64);
                $table->string(MediaColumn::SETTING_VALUE, 255);
                $table->unique(MediaColumn::SETTING_KEY);
            });
        }
    }

    public function down(SchemaBuilder $schema): void
    {
        $schema->dropIfExists(MediaTable::VARIANTS);
        $schema->dropIfExists(MediaTable::ITEM_TRANSLATIONS);
        $schema->dropIfExists(MediaTable::ITEMS);
        $schema->dropIfExists(MediaTable::SETTINGS);
    }
};
