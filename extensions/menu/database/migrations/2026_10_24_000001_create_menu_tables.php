<?php

declare(strict_types=1);

use App\Contracts\MigrationInterface;
use App\Database\SchemaBuilder;
use Extensions\Menu\Enums\MenuColumn;
use Extensions\Menu\Enums\MenuTable;

return new class implements MigrationInterface {
    public function up(SchemaBuilder $schema): void
    {
        $schema->create(MenuTable::MENUS)
            ->id(MenuColumn::ID)
            ->string(MenuColumn::SLUG, 64)
            ->unique(MenuColumn::SLUG)
            ->timestamps()
            ->softDeletes()
            ->build();

        $schema->create(MenuTable::MENU_ITEMS)
            ->id(MenuColumn::ID)
            ->int(MenuColumn::MENU_ID)
            ->nullableInt(MenuColumn::PARENT_ID)
            ->int(MenuColumn::POSITION, 0)
            ->string(MenuColumn::TARGET_TYPE, 32)
            ->string(MenuColumn::TARGET_VALUE, 512)
            ->timestamps()
            ->softDeletes()
            ->build();

        $schema->create(MenuTable::MENU_ITEM_TRANSLATIONS)
            ->id(MenuColumn::ID)
            ->int(MenuColumn::ITEM_ID)
            ->string(MenuColumn::LOCALE, 16)
            ->string(MenuColumn::LABEL, 255)
            ->unique(MenuColumn::ITEM_ID, MenuColumn::LOCALE)
            ->build();
    }

    public function down(SchemaBuilder $schema): void
    {
        $schema->dropIfExists(MenuTable::MENU_ITEM_TRANSLATIONS);
        $schema->dropIfExists(MenuTable::MENU_ITEMS);
        $schema->dropIfExists(MenuTable::MENUS);
    }
};
