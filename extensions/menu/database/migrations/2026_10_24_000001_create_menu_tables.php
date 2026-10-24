<?php

declare(strict_types=1);

use App\Contracts\MigrationInterface;
use App\Database\SchemaBuilder;
use App\Database\TableBlueprint;
use Extensions\Menu\Enums\MenuColumn;
use Extensions\Menu\Enums\MenuTable;

return new class implements MigrationInterface {
    public function up(SchemaBuilder $schema): void
    {
        $schema->create(MenuTable::MENUS, static function (TableBlueprint $table): void {
            $table->id(MenuColumn::ID);
            $table->string(MenuColumn::SLUG, 64)->unique(MenuColumn::SLUG);
            $table->timestamps();
            $table->softDeletes();
        });

        $schema->create(MenuTable::MENU_ITEMS, static function (TableBlueprint $table): void {
            $table->id(MenuColumn::ID);
            $table->int(MenuColumn::MENU_ID);
            $table->nullableInt(MenuColumn::PARENT_ID);
            $table->int(MenuColumn::POSITION, 0);
            $table->string(MenuColumn::TARGET_TYPE, 32);
            $table->string(MenuColumn::TARGET_VALUE, 512);
            $table->timestamps();
            $table->softDeletes();
        });

        $schema->create(MenuTable::MENU_ITEM_TRANSLATIONS, static function (TableBlueprint $table): void {
            $table->id(MenuColumn::ID);
            $table->int(MenuColumn::ITEM_ID);
            $table->string(MenuColumn::LOCALE, 16);
            $table->string(MenuColumn::LABEL, 255);
            $table->unique(MenuColumn::ITEM_ID, MenuColumn::LOCALE);
        });
    }

    public function down(SchemaBuilder $schema): void
    {
        $schema->dropIfExists(MenuTable::MENU_ITEM_TRANSLATIONS);
        $schema->dropIfExists(MenuTable::MENU_ITEMS);
        $schema->dropIfExists(MenuTable::MENUS);
    }
};
