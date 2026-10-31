<?php

declare(strict_types=1);

use App\Contracts\MigrationInterface;
use App\Database\SchemaBuilder;
use App\Database\TableBlueprint;
use Extensions\Campusboard\Enums\CampusboardColumn;
use Extensions\Campusboard\Enums\CampusboardTable;

return new class implements MigrationInterface {
    public function up(SchemaBuilder $schema): void
    {
        if (!$schema->hasTable(CampusboardTable::LISTINGS)) {
            $schema->create(CampusboardTable::LISTINGS, static function (TableBlueprint $table): void {
                $table->id();
                $table->string(CampusboardColumn::BOARD_TYPE, 40);
                $table->string(CampusboardColumn::TITLE, 160);
                $table->string(CampusboardColumn::DESCRIPTION, 1000);
                $table->string(CampusboardColumn::LOCATION, 120);
                $table->string(CampusboardColumn::AUTHOR_ALIAS, 80);
                $table->boolean(CampusboardColumn::IS_RESOLVED, false);
                $table->timestamps();
                $table->index(CampusboardColumn::BOARD_TYPE);
            });
        }

        if (!$schema->hasTable(CampusboardTable::RESPONSES)) {
            $schema->create(CampusboardTable::RESPONSES, static function (TableBlueprint $table): void {
                $table->id();
                $table->foreignId(CampusboardColumn::LISTING_ID);
                $table->string(CampusboardColumn::AUTHOR_ALIAS, 80);
                $table->string(CampusboardColumn::MESSAGE_TEXT, 500);
                $table->timestamps();
                $table->index(CampusboardColumn::LISTING_ID);
            });
        }
    }

    public function down(SchemaBuilder $schema): void
    {
        $schema->dropIfExists(CampusboardTable::RESPONSES);
        $schema->dropIfExists(CampusboardTable::LISTINGS);
    }
};
