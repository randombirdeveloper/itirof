<?php

declare(strict_types=1);

use App\Contracts\MigrationInterface;
use App\Database\SchemaBuilder;
use App\Database\TableBlueprint;
use Extensions\Feed\Enums\FeedColumn;
use Extensions\Feed\Enums\FeedTable;

return new class implements MigrationInterface {
    public function up(SchemaBuilder $schema): void
    {
        if (!$schema->hasTable(FeedTable::SETTINGS)) {
            $schema->create(FeedTable::SETTINGS, static function (TableBlueprint $table): void {
                $table->id();
                $table->string(FeedColumn::SETTING_KEY, 64);
                $table->longText(FeedColumn::VALUE, true);
                $table->timestamps();
                $table->unique(FeedColumn::SETTING_KEY);
            });
        }
    }

    public function down(SchemaBuilder $schema): void
    {
        $schema->dropIfExists(FeedTable::SETTINGS);
    }
};
