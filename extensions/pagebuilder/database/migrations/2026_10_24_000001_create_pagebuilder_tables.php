<?php

declare(strict_types=1);

use App\Contracts\MigrationInterface;
use App\Database\SchemaBuilder;
use App\Database\TableBlueprint;
use Extensions\Pagebuilder\Enums\PagebuilderColumn;
use Extensions\Pagebuilder\Enums\PagebuilderTable;

return new class implements MigrationInterface {
    public function up(SchemaBuilder $schema): void
    {
        $schema->create(PagebuilderTable::LAYOUTS, static function (TableBlueprint $table): void {
            $table->id(PagebuilderColumn::ID);
            $table->string(PagebuilderColumn::SLOT, 64)->unique(PagebuilderColumn::SLOT);
            $table->longText(PagebuilderColumn::DRAFT_TREE);
            $table->nullableInt(PagebuilderColumn::PUBLISHED_VERSION_ID);
            $table->int(PagebuilderColumn::VERSION, 1);
            $table->timestamps();
            $table->softDeletes();
        });

        $schema->create(PagebuilderTable::LAYOUT_VERSIONS, static function (TableBlueprint $table): void {
            $table->id(PagebuilderColumn::ID);
            $table->int(PagebuilderColumn::LAYOUT_ID);
            $table->int(PagebuilderColumn::VERSION_NO, 1);
            $table->longText(PagebuilderColumn::TREE);
            $table->int(PagebuilderColumn::CREATED_BY);
            $table->string(PagebuilderColumn::NOTE, 255);
            $table->timestamps();
        });
    }

    public function down(SchemaBuilder $schema): void
    {
        $schema->dropIfExists(PagebuilderTable::LAYOUT_VERSIONS);
        $schema->dropIfExists(PagebuilderTable::LAYOUTS);
    }
};
