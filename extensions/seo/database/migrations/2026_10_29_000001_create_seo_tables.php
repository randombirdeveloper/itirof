<?php

declare(strict_types=1);

use App\Contracts\MigrationInterface;
use App\Database\SchemaBuilder;
use App\Database\TableBlueprint;
use Extensions\Seo\Enums\SeoColumn;
use Extensions\Seo\Enums\SeoTable;

return new class implements MigrationInterface {
    public function up(SchemaBuilder $schema): void
    {
        if (!$schema->hasTable(SeoTable::SETTINGS)) {
            $schema->create(SeoTable::SETTINGS, static function (TableBlueprint $table): void {
                $table->id();
                $table->string(SeoColumn::SETTING_KEY, 64);
                $table->longText(SeoColumn::SETTING_VALUE, true);
                $table->timestamps();
                $table->unique(SeoColumn::SETTING_KEY);
            });
        }

        if (!$schema->hasTable(SeoTable::META_RULES)) {
            $schema->create(SeoTable::META_RULES, static function (TableBlueprint $table): void {
                $table->id();
                $table->string(SeoColumn::PATH_PATTERN, 255);
                $table->nullableString(SeoColumn::TITLE, 255);
                $table->nullableString(SeoColumn::DESCRIPTION, 500);
                $table->nullableString(SeoColumn::KEYWORDS, 255);
                $table->nullableString(SeoColumn::ROBOTS, 64);
                $table->nullableString(SeoColumn::OG_IMAGE, 255);
                $table->boolean(SeoColumn::IS_ACTIVE, true);
                $table->timestamps();
                $table->unique(SeoColumn::PATH_PATTERN);
            });
        }

        if (!$schema->hasTable(SeoTable::REDIRECTS)) {
            $schema->create(SeoTable::REDIRECTS, static function (TableBlueprint $table): void {
                $table->id();
                $table->string(SeoColumn::SOURCE_PATH, 255);
                $table->string(SeoColumn::TARGET_URL, 500);
                $table->int(SeoColumn::STATUS_CODE, 301);
                $table->int(SeoColumn::HIT_COUNT, 0);
                $table->boolean(SeoColumn::IS_ACTIVE, true);
                $table->timestamps();
                $table->unique(SeoColumn::SOURCE_PATH);
            });
        }
    }

    public function down(SchemaBuilder $schema): void
    {
        $schema->dropIfExists(SeoTable::REDIRECTS);
        $schema->dropIfExists(SeoTable::META_RULES);
        $schema->dropIfExists(SeoTable::SETTINGS);
    }
};
