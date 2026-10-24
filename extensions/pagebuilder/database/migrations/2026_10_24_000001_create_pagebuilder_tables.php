<?php

declare(strict_types=1);

use App\Contracts\MigrationInterface;
use App\Database\SchemaBuilder;
use Extensions\Pagebuilder\Enums\PagebuilderColumn;
use Extensions\Pagebuilder\Enums\PagebuilderTable;

return new class implements MigrationInterface {
    public function up(SchemaBuilder $schema): void
    {
        $schema->create(PagebuilderTable::LAYOUTS)
            ->id(PagebuilderColumn::ID)
            ->string(PagebuilderColumn::SLOT, 64)
            ->unique(PagebuilderColumn::SLOT)
            ->longText(PagebuilderColumn::DRAFT_TREE)
            ->nullableInt(PagebuilderColumn::PUBLISHED_VERSION_ID)
            ->int(PagebuilderColumn::VERSION, 1)
            ->timestamps()
            ->softDeletes()
            ->build();

        $schema->create(PagebuilderTable::LAYOUT_VERSIONS)
            ->id(PagebuilderColumn::ID)
            ->int(PagebuilderColumn::LAYOUT_ID)
            ->int(PagebuilderColumn::VERSION_NO, 1)
            ->longText(PagebuilderColumn::TREE)
            ->int(PagebuilderColumn::CREATED_BY)
            ->string(PagebuilderColumn::NOTE, 255)
            ->timestamps()
            ->build();
    }

    public function down(SchemaBuilder $schema): void
    {
        $schema->dropIfExists(PagebuilderTable::LAYOUT_VERSIONS);
        $schema->dropIfExists(PagebuilderTable::LAYOUTS);
    }
};
